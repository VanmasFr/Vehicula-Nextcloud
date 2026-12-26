<?php

declare(strict_types=1);

// SPDX-FileCopyrightText: Vehicula contributors
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\Vehicula\Migration;

use OCP\IDBConnection;
use OCP\Migration\IRepairStep;
use OCP\Migration\IOutput;

final class Initialize implements IRepairStep {
	public function __construct(private IDBConnection $db) {
	}

	public function getName(): string {
		return 'Initialize Vehicula settings';
	}

	public function run(IOutput $output): void {
		$q = $this->db->getQueryBuilder();
		$result = $q->select('entry_id')->from('vehicula_entries')->where($q->expr()->eq('entry_id', $q->createNamedParameter('settings')))->executeQuery();
		$exists = $result->fetchOne();
		$result->closeCursor();
		if ($exists) {
			return;
		}
		$q = $this->db->getQueryBuilder();
		$q->insert('vehicula_entries')->values([
			'entry_id' => $q->createNamedParameter('settings'),
			'kind' => $q->createNamedParameter('settings'),
			'payload' => $q->createNamedParameter('{}'),
		])->executeStatement();
	}
}
