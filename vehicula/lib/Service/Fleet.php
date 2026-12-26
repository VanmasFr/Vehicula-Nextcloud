<?php

declare(strict_types=1);

// SPDX-FileCopyrightText: Vehicula contributors
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\Vehicula\Service;

use DomainException;
use OCP\IGroupManager;
use OCP\IUser;
use OCP\IUserManager;
use OCP\IUserSession;

final class Fleet {
	public const DEFAULTS = [
		'organization'=>'', 'zone'=>'Europe/Paris', 'language'=>'fr', 'reminder'=>'14',
		'limit'=>'200', 'budget'=>'', 'email'=>'',
	];

	public function __construct(
		private Store $store,
        private Workspace $workspace,
		private IGroupManager $groups,
		private IUserManager $users,
		private IUserSession $session,
	) {
	}

	public function me(): IUser {
		return $this->session->getUser() ?? throw new DomainException('denied');
	}

    public function access(array $rows, string $uid): array {
        return $this->workspace->access($rows, $uid);
    }
    public function canSee(array $access, string $vehicle): bool {
        return $access['role'] !== 'none' && (!$access['scope'] || in_array($vehicle, $access['scope'], true));
    }
	public function account(IUser $user): array {
		return ['uid'=>$user->getUID(), 'name'=>$user->getDisplayName(), 'email'=>$user->getEMailAddress() ?? '',
			'last'=>$user->getLastLogin(), 'enabled'=>$user->isEnabled()];
	}

	public function snapshot(): array {
		$rows = $this->store->all();
		$me = $this->me();
		$a = $this->access($rows, $me->getUID());
		$admin = $a['role'] === 'admin';
		$settings = ($rows['settings'] ?? []) + self::DEFAULTS;
        $settings['language'] = $this->workspace->language();
		if (!$admin) {
			unset($settings['email'], $settings['author']);
		}
		if ($a['scope']) $a['permissions']=array_values(array_diff($a['permissions'],['vehicle.create']));
        if (!in_array('budget', $a['permissions'], true)) {
			unset($settings['budget']);
		}
		$entries = [];
		$people = [];
		if ($a['role'] !== 'none') {
			foreach ($rows as $row) {
				if ($row['kind'] === 'grant') {
					$user = $this->users->get($row['uid']);
					if ($admin) {
						$row['role']=implode(', ',array_map(fn($id)=>$rows[$id]['title'] ?? '',$row['roles']));
                        $entries[] = $user ? $row + ['name'=>$user->getDisplayName(),'enabled'=>$user->isEnabled()] : $row + ['name'=>$row['uid'],'enabled'=>false];
					}
					if ($user && ($admin || $a['role'] === 'manager')) {
						$people[] = $user->getDisplayName();
					}
				} elseif ($row['kind'] !== 'settings' && (in_array($row['kind'], ['role','vtype'], true) || $this->canSee($a, $row['vehicle'] ?: $row['id']))) {
                    if (in_array($row['kind'],['role','vtype'],true) && !$admin && $row['kind']!=='vtype') continue;
                    if (!in_array($row['kind'],['role','vtype','event'],true) && !in_array($row['kind'].'.read',$a['permissions'],true)) continue;
                    if ($row['kind']==='event' && !in_array(($row['source'] ?? '').'.read',$a['permissions'],true)) continue;
                    if ($row['kind']==='event' && !in_array('budget',$a['permissions'],true)) unset($row['cost']);
					unset($row['blob']);
                    if(isset($row['versions'])) foreach($row['versions'] as &$version) unset($version['blob']); unset($version);
                    if (!in_array('budget', $a['permissions'], true)) unset($row['budget']);
					if($row['kind']==='booking') $row['borrowerName']=$this->users->get($row['borrower'])?->getDisplayName() ?? ($row['borrower'] ?: match($settings['language']) {'fr'=>'Emprunteur non renseigné','de'=>'Entleiher nicht angegeben',default=>'Borrower not specified'});
                    $entries[] = $row;
				}
			}
		}

        $usage=[];
        if(in_array('budget',$a['permissions'],true)) {
            $year=(new \DateTimeImmutable('now',new \DateTimeZone($settings['zone'])))->format('Y');
            foreach($rows as $r) if(($r['kind']==='expense'||($r['kind']==='task'&&$r['status']==='done'))&&$this->canSee($a,$r['vehicle'])) {
                $date=$r['kind']==='task'?$r['finished']:$r['date'];
                if(str_starts_with($date,$year)) $usage[$r['vehicle']]=($usage[$r['vehicle']]??0)+(int)round((float)$r['cost']*100);
            }
            $usage=array_map(fn($cents)=>$cents/100,$usage);
            if($a['scope']) unset($settings['budget']);
        }

		return ['me'=>$this->account($me),'role'=>$a['role'],'settings'=>$settings,'entries'=>$entries,
			'budgetUsage'=>$usage, 'people'=>array_values(array_unique($people)), 'zones'=>$admin ? \DateTimeZone::listIdentifiers() : [], 'permissions'=>$a['permissions'], 'workspace'=>$this->workspace->summary(), 'permissionChoices'=>Workspace::permissions(), 'members'=>array_values(array_filter($this->workspace->members($rows),fn($m)=>$m['uid']===$me->getUID()||in_array('reserveOthers',$a['permissions'],true)))];
	}

	public function check(array $rows, string $id, int $rev): array {
		$row = $rows[$id] ?? (($rows['settings']['id'] ?? '') === $id ? $rows['settings'] : null) ?? throw new DomainException('missing');
		if ($row['rev'] !== $rev) {
			throw new DomainException('conflict');
		}
		return $row;
	}

    public function writable(array $rows, string $kind, string $vehicle, bool $delete = false, bool $create = false): string {
        $a = $this->access($rows, $this->me()->getUID());
        $permission = in_array($kind, ['grant','settings','role','vtype'], true) ? 'manage' : $kind.'.'.($delete ? 'delete' : ($create?'create':'update'));
        if (($permission !== 'manage' && !$this->canSee($a,$vehicle)) || !in_array($permission,$a['permissions'],true)) throw new DomainException('denied');
        if (!in_array($kind,['vehicle','grant','settings','role','vtype'],true) && ($rows[$vehicle]['kind'] ?? '') !== 'vehicle') throw new DomainException('missing');
        return $a['role'];
    }
	private function log(array $rows, string $vehicle, string $action, array $row): void {
		$this->store->put('event', $vehicle, [
			'author'=>$this->me()->getDisplayName(),'at'=>time(),'action'=>$action,
			'source'=>$row['kind'],'target'=>$row['id'],'type'=>$row['type'] ?? '',
			'title'=>$row['title'] ?? ($row['plate'] ?? ''),'notes'=>$row['notes'] ?? '',
			'reading'=>($row['reading'] ?? '') !== '' ? $row['reading'] : ($row['mileage'] ?? $rows[$vehicle]['mileage'] ?? ''),
			'cost'=>$row['cost'] ?? '', 'status'=>$row['status'] ?? '',
		]);
	}

	public function save(array $item, ?array $upload = null): string {
		return $this->store->change(function ($rows) use ($item, $upload) {
			$id = (string)($item['id'] ?? '');
			$old = $id !== '' ? $this->check($rows, $id, (int)($item['rev'] ?? 0)) : null;
			$kind = $old['kind'] ?? $item['kind'] ?? '';
			if (!is_string($kind) || ($kind === 'settings' && !$old) || (in_array($kind, ['document','photo'], true) !== ($upload !== null)) ) {
				throw new DomainException('invalid');
			}
			$vehicle = $old['vehicle'] ?? (in_array($kind,['settings','grant','vehicle','role','vtype'], true) ? '' : (string)($item['vehicle'] ?? ''));
			$role = $this->writable($rows, $kind, $kind === 'vehicle' ? $id : $vehicle,false,$old===null);
			if (in_array($kind,['grant','role','vtype'],true)) return $this->workspace->saveMember($rows,$item,$old);
            $data = Validation::clean($kind, $item);
            if ($kind === 'settings' && $data['organization']==='') throw new DomainException('invalid');
            if ($kind === 'booking') {
                if ($old && $old['borrower'] !== $this->me()->getUID() && !in_array('reserveOthers',$this->access($rows,$this->me()->getUID())['permissions'],true)) throw new DomainException('denied');
                $data = $this->workspace->booking($rows,$data);
                if (($rows[$vehicle]['status'] ?? '')==='sold') throw new DomainException('soldVehicle');
                $borrower=$this->access($rows,$data['borrower']);
                if(!$this->canSee($borrower,$vehicle)) throw new DomainException('denied');
            }
            if ($kind === 'vehicle') {
                if ($data['status'] !== 'sold') $data['soldDate']='';
                $data['cover']=$old['cover'] ?? '';
                $types = array_merge(Validation::TYPES,array_column(array_filter($rows,fn($r)=>$r['kind']==='vtype'),'id'));
                if (!in_array($data['type'],$types,true)) throw new DomainException('invalid');
                if ($data['status']==='sold' && !$data['soldDate']) throw new DomainException('invalid');
            }
            $access=$this->access($rows,$this->me()->getUID());
            if (in_array($kind,['settings','vehicle'],true) && (!in_array('budget',$access['permissions'],true) || ($kind==='settings' && $access['scope']))) $data['budget']=$old['budget'] ?? '';
			$action = $old ? 'updated' : 'created';
			$config = $rows['settings'] + self::DEFAULTS;
			$today = (new \DateTimeImmutable('now', new \DateTimeZone($config['zone'])))->format('Y-m-d');
			foreach ($rows as $r) {
				if ($r['kind'] !== $kind || $r['id'] === $id) {
					continue;
				}
				if (($kind === 'vehicle' && preg_replace('/[\s-]/u','',$r['plate']) === preg_replace('/[\s-]/u','',$data['plate']))
					|| ($kind === 'grant' && $r['uid'] === $data['uid'])) {
					throw new DomainException('duplicate');
				}
				if ($kind === 'booking' && $r['vehicle'] === $vehicle && $r['date'] <= $data['end'] && $r['end'] >= $data['date']) {
					throw new DomainException('overlap');
				}
			}
			if ($kind === 'task' || $kind === 'issue') {

				if ($data['status'] === 'done') {
					$data['finished'] = $data['finished'] ?: $today;
					if ($data['finished'] > $today) {
						throw new DomainException('future');
					}
					if (($old['status'] ?? '') !== 'done') {
						$action = 'completed';
					}
					$v = $rows[$vehicle];
					if ($kind === 'task' && (int)$data['reading'] > (int)$v['mileage']) {
						$this->store->put('vehicle','',['mileage'=>$data['reading']] + $v,$v);
					}
				} else {
					$data['finished'] = '';
					if ($kind === 'task') $data['cost'] = $data['reading'] = '';
				}
			}
			if ($upload) {
                $data['versions']=$old['versions'] ?? [];
                if($old) $data['versions'][]=array_intersect_key($old,array_flip(['blob','mime','filename','size','date','author','at']));
				if ($upload['size'] > (int)$config['limit'] * 1048576) {
					throw new DomainException('tooBig');
				}
				if ($data['related'] !== '' && (($rows[$data['related']]['vehicle'] ?? '') !== $vehicle || !in_array($rows[$data['related']]['kind'], ['issue','task','expense'], true))) {
					throw new DomainException('invalid');
				}
				$data += $upload;
				$data['title'] = $data['title'] ?: $upload['filename'];
				$data['date'] = $today;
			}
			if ($old && $kind==='settings') foreach(['fleet','owner','fleetCreatedUs'] as $preserve) if(isset($old[$preserve])) $data[$preserve]=$old[$preserve];
            $data['createdBy'] = $old['createdBy'] ?? ($old['author'] ?? $this->me()->getDisplayName());
            $data['createdAt'] = $old['createdAt'] ?? ($old['at'] ?? time());
            $data['at'] = time();
			$data['author'] = $this->me()->getDisplayName();
			$key = $this->store->put($kind, $vehicle, $data, $old);
			if (!in_array($kind, ['grant','settings'], true)) {
				$this->log($rows, $vehicle ?: $key, $action, ['id'=>$key,'kind'=>$kind] + $data);
			}
			return $key;
		});
	}

    public function fileAction(string $id,int $rev,string $action,int $version): void {
        $this->store->change(function($rows) use($id,$rev,$action,$version) {
            $row=$this->check($rows,$id,$rev);
            if(!in_array($row['kind'],['photo','document'],true)) throw new DomainException('invalid');
            $this->writable($rows,$row['kind'],$row['vehicle']);
            if($action==='cover') {
                if($row['kind']!=='photo') throw new DomainException('invalid');
                $this->writable($rows,'vehicle',$row['vehicle']);
                $v=$rows[$row['vehicle']];
                $this->store->put('vehicle','',['cover'=>($v['cover'] ?? '')===$id?'':$id]+$v,$v);
            } elseif($action==='restore') {
                $v=$row['versions'][$version] ?? throw new DomainException('missing');
                $row['versions'][]=array_intersect_key($row,array_flip(['blob','mime','filename','size','date','author','at']));
                $this->store->put($row['kind'],$row['vehicle'],['at'=>time(),'author'=>$this->me()->getDisplayName()]+$v+$row,$row);
            } else throw new DomainException('invalid');
        });
    }

	public function transfer(string $id, int $rev, string $destination): void {
		$source = $this->store->fleet;
		if (!$source || !$destination || $destination === $source) throw new DomainException('invalid');
		try {
			$this->store->change(function (array $rows) use ($id, $rev, $destination) {
				$uid = $this->me()->getUID();
				if (($rows['settings']['owner'] ?? '') !== $uid || $this->access($rows, $uid)['role'] !== 'admin') {
					throw new DomainException('denied');
				}
				$vehicle = $this->check($rows, $id, $rev);
				if ($vehicle['kind'] !== 'vehicle') throw new DomainException('invalid');
				$this->store->fleet = $destination;
				$target = $this->store->all();
				if (($target['settings']['owner'] ?? '') !== $uid || $this->access($target, $uid)['role'] !== 'admin') {
					throw new DomainException('denied');
				}
				$custom = $rows[$vehicle['type']] ?? null;
				foreach ($target as $row) {
					if ($row['kind'] === 'vehicle' && preg_replace('/[\s-]/u','',$row['plate']) === preg_replace('/[\s-]/u','',$vehicle['plate'])) {
						throw new DomainException('duplicate');
					}
					if ($row['kind'] === 'vtype' && $custom && $row['title'] === $custom['title']) {
						$vehicle['type'] = $row['id'];
						$custom = null;
					}
				}
				if ($custom && $custom['kind'] === 'vtype') {
					$vehicle['type'] = $this->store->put('vtype','',['title'=>$custom['title'],'icon'=>$custom['icon']]);
				}
				$today = (new \DateTimeImmutable('now', new \DateTimeZone($target['settings']['zone'] ?? self::DEFAULTS['zone'])))->format('Y-m-d');
				$this->store->put('vehicle', '', $vehicle, $vehicle);
				foreach ($rows as $row) {
					if ($row['vehicle'] !== $id) continue;
					if ($row['kind'] === 'booking' && $row['end'] >= $today && $row['borrower'] !== '' &&
						!$this->canSee($this->access($target, $row['borrower']), $id)) {
						throw new DomainException('transferBooking');
					}
					// Keep IDs, file blobs, versions and links between records intact.
					$this->store->put($row['kind'], $id, $row, $row);
				}
				$this->log($target, $id, 'transferred', $vehicle);
				$this->store->fleet = $rows['settings']['id'];
				foreach ($rows as $grant) {
					if ($grant['kind'] !== 'grant' || !in_array($id, $grant['scope'], true)) continue;
					// An empty scope grants full access. Do not revive old grants on a return transfer.
					$grant['scope'] = array_values(array_diff($grant['scope'], [$id])) ?: ['removed'];
					$this->store->put('grant', '', $grant, $grant);
				}
			});
		} finally {
			$this->store->fleet = $source;
		}
	}

	public function remove(string $id, int $rev): array {
		return $this->store->change(function ($rows) use ($id, $rev) {
			$row = $this->check($rows, $id, $rev);
			$kind = $row['kind'];
			$this->writable($rows, $kind, $kind === 'vehicle' ? $id : $row['vehicle'], true);
            if ($kind === 'vtype') foreach($rows as $vehicle) if($vehicle['kind']==='vehicle' && $vehicle['type']===$id) throw new DomainException('roleUsed');
            if ($kind === 'role') foreach ($rows as $member) if ($member['kind']==='grant' && in_array($id,$member['roles'] ?? [],true)) throw new DomainException('roleUsed');
			if ($kind === 'grant' && $row['uid'] === ($rows['settings']['owner'] ?? '')) {
				throw new DomainException('denied');
			}
			if (in_array($kind, ['settings','event'], true) || ($kind === 'grant' && $row['uid'] === $this->me()->getUID())) {
				throw new DomainException('denied');
			}
			$blobs = [];
			foreach ($rows as $r) {
				if ($r['id'] === $id || ($kind === 'vehicle' && $r['vehicle'] === $id)) {
					if (isset($r['blob'])) {
						$blobs[] = $r['blob'];
                        foreach($r['versions'] ?? [] as $version) $blobs[]=$version['blob'];
					}
					$this->store->drop($r['id']);
				} elseif (($r['related'] ?? '') === $id) {
					$this->store->put($r['kind'],$r['vehicle'],['related'=>''] + $r,$r);
				}
			}
			if ($row['vehicle']) {
				$this->log($rows, $row['vehicle'], 'deleted', $row);
			}
			return $blobs;
		});
	}
}
