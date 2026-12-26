<?php

declare(strict_types=1);

// SPDX-FileCopyrightText: Vehicula contributors
// SPDX-License-Identifier: AGPL-3.0-or-later

return ['routes' => [
 ['name'=>'fleet#transfer','url'=>'/api/transfer','verb'=>'POST'],
 ['name'=>'fleet#preferences','url'=>'/api/preferences','verb'=>'POST'],
 ['name'=>'fleet#fileAction','url'=>'/api/file-action','verb'=>'POST'],
    ['name'=>'fleet#workspace','url'=>'/api/workspace','verb'=>'POST'],
	['name' => 'page#index', 'url' => '/', 'verb' => 'GET'],
	['name' => 'fleet#index', 'url' => '/api/fleet', 'verb' => 'GET'],
	['name' => 'fleet#save', 'url' => '/api/entries', 'verb' => 'POST'],
	['name' => 'fleet#remove', 'url' => '/api/entries/{key}', 'verb' => 'DELETE'],
	['name' => 'fleet#upload', 'url' => '/api/files', 'verb' => 'POST'],
	['name' => 'fleet#read', 'url' => '/api/files/{key}', 'verb' => 'GET'],
]];
