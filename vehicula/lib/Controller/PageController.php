<?php

declare(strict_types=1);

// SPDX-FileCopyrightText: Vehicula contributors
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\Vehicula\Controller;

use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\TemplateResponse;

final class PageController extends Controller {
	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function index(): TemplateResponse {
		return new TemplateResponse('vehicula', 'main');
	}
}
