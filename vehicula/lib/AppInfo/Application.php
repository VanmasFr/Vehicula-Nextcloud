<?php

declare(strict_types=1);

// SPDX-FileCopyrightText: Vehicula contributors
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\Vehicula\AppInfo;

use OCA\Vehicula\Notification\Notifier;
use OCA\Vehicula\Service\AccountDeleted;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\User\Events\UserDeletedEvent;

final class Application extends App implements IBootstrap {
	public function __construct() {
		parent::__construct('vehicula');
	}

	public function register(IRegistrationContext $context): void {
		$context->registerNotifierService(Notifier::class);
		$context->registerEventListener(UserDeletedEvent::class, AccountDeleted::class);
	}

	public function boot(IBootContext $context): void {
	}
}
