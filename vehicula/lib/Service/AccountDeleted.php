<?php

declare(strict_types=1);

// SPDX-FileCopyrightText: Vehicula contributors
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\Vehicula\Service;

use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\User\Events\UserDeletedEvent;

final class AccountDeleted implements IEventListener {
	public function __construct(private Store $store) {
	}

	public function handle(Event $event): void {
		if ($event instanceof UserDeletedEvent) {
			$uid = $event->getUser()->getUID();
			$this->store->change(function ($rows) use ($uid) {
				foreach ($rows as $item) {
					if ($item['kind'] === 'grant' && $item['uid'] === $uid) {
						$this->store->drop($item['id']);
					}
				}
			});
		}
	}
}
