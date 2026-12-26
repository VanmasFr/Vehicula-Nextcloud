<?php

declare(strict_types=1);

// SPDX-FileCopyrightText: Vehicula contributors
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\Vehicula\Service;

use DomainException;

final class Validation {
	public static function l10nManifest(): array {
		$defaults = ['source'=>'en', 'fallback'=>'en', 'languages'=>['fr','en','de']];
		$path = dirname(__DIR__, 2).'/i18n.json';
		if (!is_readable($path)) return $defaults;
		try {
			$data = json_decode((string)file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
		} catch (\JsonException) {
			return $defaults;
		}
		return is_array($data) ? array_merge($defaults, $data) : $defaults;
	}

	public static function languages(): array {
		$languages = self::l10nManifest()['languages'] ?? [];
		if (!is_array($languages)) return ['fr','en','de'];
		$languages = array_values(array_filter($languages, fn($language) => is_string($language) && preg_match('/^[a-z]{2}(?:[-_][A-Za-z]{2})?$/', $language)));
		return $languages ?: ['fr','en','de'];
	}

	public static function fallback(): string {
		$fallback = self::l10nManifest()['fallback'] ?? 'en';
		return is_string($fallback) && in_array($fallback, self::languages(), true) ? $fallback : 'en';
	}

	public const TYPES = ['car','van','truck','motorcycle'];
	public const TASKS = ['oil','inspection','service','repair','tires','battery','other'];
	public const DOCUMENTS = ['manual','registration','insurance','inspection','invoice','warranty','leasing','accident','purchase','sale','quote','expenseNote','other'];
	public const PHOTOS = ['general','damage','before','after'];
	public const CATEGORIES = ['preventive','corrective','inspection'];
	public const STATUSES = ['todo','planned','progress','done'];
	private const PRIORITIES = ['high','medium','low'];

	public static function fields(string $kind): array {
		return match ($kind) {
			'vehicle' => [
				'plate'=>'required', 'type'=>'required', 'make'=>'required', 'model'=>'required',
				'year'=>'year', 'fuel'=>['diesel','petrol','electric','hybrid','other'],
				'mileage'=>'integer', 'vin'=>'text', 'status'=>['active','inRepair','inactive','sold'],
				'color'=>'text','body'=>'text','acquired'=>'date','owner'=>'text','location'=>'text',
				'consumption'=>'number','insurance'=>'text','expiry'=>'date','purchase'=>'money',
				'soldDate'=>'date','valuation'=>'money','budget'=>'money','notes'=>'long',
			],
			'task' => [
				'type'=>self::TASKS,'title'=>'text','category'=>self::CATEGORIES, 'priority'=>self::PRIORITIES,
				'status'=>self::STATUSES,'date'=>'date','threshold'=>'integer','estimate'=>'money',
				'assignee'=>'text','notes'=>'long','finished'=>'date','cost'=>'money','reading'=>'integer','checks'=>'checks',
			],
			'booking' => ['borrower'=>'required','title'=>'text','date'=>'day','end'=>'day','notes'=>'long'],
			'issue' => ['notes'=>'description','priority'=>self::PRIORITIES,'type'=>['mechanical','electronic','bodywork','other'],'date'=>'day','status'=>self::STATUSES,'finished'=>'date'],
			'expense' => ['title'=>'required','date'=>'day','category'=>self::CATEGORIES,'cost'=>'amount','notes'=>'long'],
			'grant' => ['uid'=>'required','role'=>['admin','manager','user','guest'],'scope'=>'scope'],
			'settings' => ['organization'=>'text','zone'=>'zone','language'=>self::languages(),'reminder'=>['7','14','30'],'limit'=>['200'],'email'=>'email','budget'=>'money'],
			'photo','document' => ['title'=>'text','notes'=>'long','type'=>$kind === 'photo' ? self::PHOTOS : self::DOCUMENTS,'related'=>'text'],
			default => throw new DomainException('invalid'),
		};
	}

	public static function clean(string $kind, array $input): array {
		$out = [];
		foreach (self::fields($kind) as $key => $rule) {
			$value = $input[$key] ?? '';
			if ($rule === 'scope') {
				if (!is_array($value) || count(array_filter($value, 'is_string')) !== count($value)) {
					throw new DomainException('invalid');
				}
				$out[$key] = array_values(array_unique($value));
				continue;
			}
			if ($rule === 'checks') {
				if (!is_array($value) || count($value) > 100) {
					throw new DomainException('invalid');
				}
				$out[$key] = [];
				foreach ($value as $check) {
					if (!is_string($check['label'] ?? null) || trim($check['label']) === '' || mb_strlen($check['label']) > 250) {
						throw new DomainException('invalid');
					}
					$out[$key][] = ['label'=>trim($check['label']), 'done'=>($check['done'] ?? false) === true];
				}
				continue;
			}
			if (!is_scalar($value)) {
				throw new DomainException('invalid');
			}
			$v = trim((string)$value);
			$ok = is_array($rule) ? in_array($v, $rule, true) : match ($rule) {
				'text','required' => mb_strlen($v) <= 250 && ($v !== '' || $rule === 'text'),
				'long','description' => mb_strlen($v) <= 5000 && ($v !== '' || $rule === 'long'),
				'date','day' => ($v === '' && $rule === 'date') || (strlen($v) === 10 && preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $v) && checkdate((int)substr($v,5,2),(int)substr($v,8,2),(int)$v)),
				'year' => $v === '' || (ctype_digit($v) && (int)$v >= 1800 && (int)$v <= 2200),
				'integer' => $v === '' || (ctype_digit($v) && strlen($v) <= 9),
				'number','money','amount' => ($v === '' && $rule !== 'amount') || preg_match('/^\d{1,10}(\.\d{1,2})?$/D', $v),
				'email' => $v === '' || filter_var($v, FILTER_VALIDATE_EMAIL),
				'zone' => in_array($v, \DateTimeZone::listIdentifiers(), true),
				default => false,
			};
			if (!$ok) {
				throw new DomainException('invalid');
			}
			$out[$key] = $v;
		}
		if ($kind === 'vehicle') {
			$out['plate'] = mb_strtoupper($out['plate']);
			$out['mileage'] = $out['mileage'] ?: '0';
		}
		if ($kind === 'task' && $out['date'] === '' && $out['threshold'] === '' && $out['status'] !== 'done') {
			throw new DomainException('needDue');
		}
		if ($kind === 'booking' && $out['date'] > $out['end']) {
			throw new DomainException('invalid');
		}
		return $out;
	}
}
