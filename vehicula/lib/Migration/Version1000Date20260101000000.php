<?php

declare(strict_types=1);

// SPDX-FileCopyrightText: Vehicula contributors
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\Vehicula\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

final class Version1000Date20260101000000 extends SimpleMigrationStep {
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		$schema = $schemaClosure();
		if ($schema->hasTable('vehicula_entries')) {
			return null;
		}
		$table = $schema->createTable('vehicula_entries');
		$table->addColumn('entry_id', Types::STRING, ['length' => 40]);
		$table->addColumn('kind', Types::STRING, ['length' => 24]);
		$table->addColumn('vehicle', Types::STRING, ['length' => 40, 'default' => '']);
		$table->addColumn('revision', Types::INTEGER, ['default' => 1]);
		$table->addColumn('payload', Types::TEXT);
		$table->setPrimaryKey(['entry_id']);
		$table->addIndex(['vehicle','kind'], 'vehicula_vehicle');
		return $schema;
	}
}
