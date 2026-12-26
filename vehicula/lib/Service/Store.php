<?php

declare(strict_types=1);

// SPDX-FileCopyrightText: Vehicula contributors
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\Vehicula\Service;

use OCP\IDBConnection;

final class Store {
	private const TABLE = 'vehicula_entries';

	public ?string $fleet = null;

	public function __construct(private IDBConnection $db) {
	}

	/** Serialize changes to related records, including role checks and plate uniqueness. */
	public function change(callable $action): mixed {
		$this->db->beginTransaction();
		try {
			$q = $this->db->getQueryBuilder();
			$q->update(self::TABLE)->set('revision', 'revision')
				->where($q->expr()->eq('kind', $q->createNamedParameter('settings')))->executeStatement();
			$result = $action($this->all());
			$this->db->commit();
			return $result;
		} catch (\Throwable $e) {
			$this->db->rollBack();
			throw $e;
		}
	}

	public function all(?string $fileId = null): array {
		$q = $this->db->getQueryBuilder();
		$q->select('*')->from(self::TABLE);
		$result = $q->executeQuery();
		$rows = [];
		while ($row = $result->fetch()) {
			$id = $row['entry_id'];
			$rows[$id] = [
				'id' => $id, 'kind' => $row['kind'], 'vehicle' => $row['vehicle'],
				'rev' => (int)$row['revision'],
			] + json_decode($row['payload'], true, 32, JSON_THROW_ON_ERROR);
		}
		$result->closeCursor();
		if ($this->fleet !== null) {
            $rows = array_filter($rows, fn($r) => ($r['fleet'] ?? '') === $this->fleet);
            foreach ($rows as $id=>$row) {
                if ($row['kind'] === 'settings') { unset($rows[$id]); $rows['settings'] = $row; }
            }
        }
        return $rows;
	}

	public function put(string $kind, string $vehicle, array $data, ?array $old = null): string {
		$id = $old['id'] ?? bin2hex(random_bytes(16));
		if ($this->fleet !== null) $data['fleet'] = $this->fleet;
		unset($data['id'], $data['kind'], $data['vehicle'], $data['rev']);
		$q = $this->db->getQueryBuilder();
		$payload = $q->createNamedParameter(json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
		$key = $q->createNamedParameter($id);
		if ($old === null) {
			$q->insert(self::TABLE)->values([
				'entry_id' => $key, 'kind' => $q->createNamedParameter($kind),
				'vehicle' => $q->createNamedParameter($vehicle), 'payload' => $payload,
			]);
		} else {
			$q->update(self::TABLE)->set('payload', $payload)
				->set('revision', $q->createNamedParameter($old['rev'] + 1))
				->where($q->expr()->eq('entry_id', $key));
		}
		$q->executeStatement();
		return $id;
	}

	public function drop(string $id): void {
		$q = $this->db->getQueryBuilder();
		$q->delete(self::TABLE)->where($q->expr()->eq('entry_id', $q->createNamedParameter($id)))->executeStatement();
	}
}
