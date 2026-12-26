<?php

declare(strict_types=1);

// SPDX-FileCopyrightText: Vehicula contributors
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\Vehicula\Controller;

use DomainException;
use OCA\Vehicula\Service\Fleet;
use OCA\Vehicula\Service\Store;
use OCA\Vehicula\Service\Workspace;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\Response;
use OCP\AppFramework\Http\StreamResponse;
use OCP\Files\IAppData;
use OCP\Files\NotFoundException;
use OCP\Files\SimpleFS\ISimpleFolder;
use OCP\IRequest;
use OCP\Notification\IManager;
use Psr\Log\LoggerInterface;

final class FleetController extends Controller {
	public function __construct(
		IRequest $request,
		private Fleet $fleet,
        private Workspace $workspace,
        private \OCA\Vehicula\Service\Preferences $preferences,
		private Store $store,
		private IAppData $files,
		private LoggerInterface $logger,
		private IManager $notifications,
        private \OCP\Mail\IMailer $mailer,
        private \OCP\IUserManager $users,
        private \OCP\IConfig $config,
        private \OCP\IURLGenerator $urls,
	) {
		parent::__construct('vehicula', $request);
	}

	private function respond(callable $fn): JSONResponse {
		try {
			$response = new JSONResponse($fn());
			$response->addHeader('Cache-Control', 'private, no-store');
			return $response;
		} catch (DomainException $e) {
			return new JSONResponse(['error'=>$e->getMessage()], match ($e->getMessage()) {
				'denied'=>403, 'conflict','duplicate','overlap'=>409, 'missing'=>404, default=>422,
			});
		}
	}

	#[NoAdminRequired]
	public function index(): JSONResponse {
		return $this->respond(function () { $this->workspace->select((string)$this->request->getHeader("X-Vehicula-Fleet")); return $this->fleet->snapshot(); });
	}

	#[NoAdminRequired]
	public function save(array $item): JSONResponse {
		return $this->respond(function () use ($item) {
            $this->workspace->select((string)$this->request->getHeader("X-Vehicula-Fleet"));
			$id = $this->fleet->save($item);
			if (($item['kind'] ?? '') === 'grant' && empty($item['id'])) {
				try {
					$recipient = $this->store->all()[$id]['uid'];
					$notification = $this->notifications->createNotification()
						->setApp('vehicula')->setUser($recipient)
						->setObject('grant', $id)->setSubject('invited')
						->setDateTime(new \DateTime());
					$this->notifications->notify($notification);
                    $user=$this->users->get($recipient);
                    if($user?->getEMailAddress()) {
                        $lang=$this->config->getUserValue($recipient,'core','lang','en');
                        $subject=match(substr($lang,0,2)){'fr'=>'Invitation à une flotte Vehicula','de'=>'Einladung zu einer Vehicula-Flotte',default=>'Invitation to a Vehicula fleet'};
                        $body=$subject.' · '.$this->store->all()['settings']['organization']."\n".$this->urls->linkToRouteAbsolute('vehicula.page.index');
                        $message=$this->mailer->createMessage()->setSubject($subject)->setFrom([\OCP\Util::getDefaultEmailAddress('vehicula')=>'Vehicula'])->setTo([$user->getEMailAddress()])->setPlainBody($body);
                        $this->mailer->send($message);
                    }

				} catch (\Throwable $e) {
					$this->logger->warning('Vehicula: invitation failed', ['exception'=>$e]);
				}
			}
			return ['id'=>$id];
		});
	}

	#[NoAdminRequired]
	public function transfer(string $key, int $rev, string $destination): JSONResponse {
		return $this->respond(function () use ($key, $rev, $destination) {
			$this->workspace->select((string)$this->request->getHeader('X-Vehicula-Fleet'));
			$this->fleet->transfer($key, $rev, $destination);
			return ['id'=>$key];
		});
	}

	#[NoAdminRequired]
	public function remove(string $key, int $rev): JSONResponse {
		return $this->respond(function () use ($key, $rev) {
            $this->workspace->select((string)$this->request->getHeader("X-Vehicula-Fleet"));
			foreach ($this->fleet->remove($key, $rev) as $blob) {
				$this->discard($blob);
			}
			return ['ok'=>true];
		});
	}

    #[NoAdminRequired]
    public function workspace(string $action, string $value): JSONResponse {
        return $this->respond(function() use($action,$value) {
            if($action==='create') return ['id'=>$this->workspace->create($value)];
            if($action==='accept') { $this->workspace->accept($value); return ['id'=>$this->store->all()[$value]['fleet']]; }
            throw new DomainException('invalid');
        });
    }

    #[NoAdminRequired]
    public function fileAction(string $key,int $rev,string $action,int $version=-1): JSONResponse {
        return $this->respond(function() use($key,$rev,$action,$version) {
            $this->workspace->select((string)$this->request->getHeader('X-Vehicula-Fleet'));
            $this->fleet->fileAction($key,$rev,$action,$version);return ['ok'=>true];
        });
    }

    #[NoAdminRequired]
    public function preferences(array $value=[]): JSONResponse {
        return $this->respond(function() use($value){
            $uid=$this->fleet->me()->getUID();
            if($value) $this->preferences->set($uid,$value);
            return $this->preferences->get($uid);
        });
    }

	private function folder(): ISimpleFolder {
		try {
			return $this->files->getFolder('attachments');
		} catch (NotFoundException) {
			return $this->files->newFolder('attachments');
		}
	}

	private function discard(string $blob): void {
		try {
			$this->folder()->getFile($blob)->delete();
		} catch (NotFoundException) {
		} catch (\Throwable $e) {
			$this->logger->warning('Vehicula: failed to remove attachment '.$blob, ['exception'=>$e]);
		}
	}

	#[NoAdminRequired]
	public function upload(string $metadata = ''): JSONResponse {
		return $this->respond(function () use ($metadata) {
            $this->workspace->select((string)$this->request->getHeader("X-Vehicula-Fleet"));
			$item = json_decode($metadata, true, 10);
			$kind = $item['kind'] ?? '';
			if (!in_array($kind, ['photo','document'], true)) {
				throw new DomainException('invalid');
			}
			$rows = $this->store->all();
			$this->fleet->writable($rows, $kind, (string)($item['vehicle'] ?? ''),false,empty($item['id']));
			$f = $this->request->getUploadedFile('attachment');
			if (!$f || $f['error'] !== UPLOAD_ERR_OK || !$f['size'] || $f['size'] > (int)($rows['settings'] + Fleet::DEFAULTS)['limit'] * 1048576) {
				throw new DomainException('tooBig');
			}
			$name = mb_substr(basename($f['name']), -250);
			$ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
			$mime = (new \finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
			$image = ['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp','gif'=>'image/gif'];
			if (isset($image[$ext]) && $image[$ext] === $mime && @getimagesize($f['tmp_name'])) {
				// Raster image verified.
			} elseif ($kind === 'document' && $ext === 'pdf' && $mime === 'application/pdf') {
				// PDF preview is served by the same authenticated route.
			} elseif ($kind === 'document' && in_array($ext, ['doc','docx','xls','xlsx','ppt','pptx','odt','ods','odp'], true)
				&& preg_match('~^application/(zip|x-ole-storage|msword|vnd\.|C[DF]|octet-stream)~i', $mime)) {
				$mime = 'application/octet-stream';
			} else {
				throw new DomainException('fileType');
			}
			$blob = bin2hex(random_bytes(24)).'.'.$ext;
			$stream = fopen($f['tmp_name'], 'rb');
			try {
				$file = $this->folder()->newFile($blob, $stream);
				if ($file->getSize() !== $f['size']) {
					throw new DomainException('fileError');
				}
				return ['id'=>$this->fleet->save($item, ['blob'=>$blob,'mime'=>$mime,'filename'=>$name,'size'=>$f['size']])];
			} catch (\Throwable $e) {
				$this->discard($blob);
				throw $e;
			} finally {
				if (is_resource($stream)) {
					fclose($stream);
				}
			}
		});
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function read(string $key, bool $download = false, int $version = -1): Response {
		$all=$this->store->all();
        if(!isset($all[$key])) return new JSONResponse(['error'=>'missing'],404);
        try { $this->workspace->select($all[$key]['fleet'] ?? ''); } catch(DomainException) { return new JSONResponse(['error'=>'missing'],404); }
        $rows = $this->store->all();
		$row = $rows[$key] ?? [];
        $access=$this->fleet->access($rows,$this->fleet->me()->getUID());
        if(!in_array(($row['kind'] ?? '').'.read',$access['permissions'],true)) return new JSONResponse(['error'=>'missing'],404);
		if (!isset($row['blob']) || !$this->fleet->canSee($this->fleet->access($rows, $this->fleet->me()->getUID()), $row['vehicle'])) {
			return new JSONResponse(['error'=>'missing'], 404);
		}
if ($version>=0) { if(!isset($row['versions'][$version])) return new JSONResponse(['error'=>'missing'],404); $row=$row['versions'][$version]+$row; }
		try {
			$file = $this->folder()->getFile($row['blob']);
		} catch (NotFoundException) {
			return new JSONResponse(['error'=>'missing'], 404);
		}
		$mode = !$download && ($row['mime'] === 'application/pdf' || str_starts_with($row['mime'],'image/')) ? 'inline' : 'attachment';
		$response = new StreamResponse($file->read(), 200, [
			'Content-Type'=>$row['mime'], 'Content-Length'=>(string)$file->getSize(),
			'Content-Disposition'=>$mode."; filename*=UTF-8''".rawurlencode($row['filename']),
			'Cache-Control'=>'private, no-store', 'X-Content-Type-Options'=>'nosniff',
		]);

		if ($mode === 'inline' && $row['mime'] === 'application/pdf') {
			$response->getContentSecurityPolicy()->addAllowedFrameAncestorDomain("'self'");
		}
		return $response;
	}
}
