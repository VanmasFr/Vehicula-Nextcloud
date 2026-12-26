<?php

declare(strict_types=1);

// SPDX-FileCopyrightText: Vehicula contributors
// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\Vehicula\Notification;

use OCP\IURLGenerator;
use OCP\Notification\INotification;
use OCP\Notification\INotifier;
use OCP\Notification\UnknownNotificationException;

final class Notifier implements INotifier {
	public function __construct(private IURLGenerator $urls) {
	}

	public function getID(): string {
		return 'vehicula';
	}

	public function getName(): string {
		return 'Vehicula';
	}

	public static function title(string $lang, int $count): string {
		return 'Vehicula · '.match (substr($lang,0,2)) {
			'fr' => 'Échéances à vérifier',
			'de' => 'Fälligkeiten prüfen',
			default => 'Deadlines to review',
		}.' ('.$count.')';
	}

    public static function eventLabel(string $lang,string $type): string {
        $labels=[
            'due'=>['Échéances à vérifier','Deadlines to review','Fälligkeiten prüfen'],
            'budget'=>['Seuil de budget atteint','Budget threshold reached','Budgetgrenze erreicht'],
            'issue'=>['Signalements à traiter','Issues to review','Meldungen prüfen'],
            'booking'=>['Vos réservations','Your reservations','Ihre Reservierungen'],
        ];
        $index=match(substr($lang,0,2)){'fr'=>0,'de'=>2,default=>1};
        return ($labels[$type]??$labels['due'])[$index];
    }

	public function prepare(INotification $notification, string $languageCode): INotification {
		if ($notification->getApp() !== 'vehicula' || !in_array($notification->getSubject(), ['due','invited','digest'], true)) {
			throw new UnknownNotificationException();
		}
		if ($notification->getSubject()==='digest') {
            $p=$notification->getSubjectParameters();
            $label=self::eventLabel($languageCode,$p[3]??'due');
            return $notification->setParsedSubject('Vehicula · '.$p[0].' · '.$label.' ('.$p[1].')')->setLink($this->urls->linkToRouteAbsolute('vehicula.page.index').'?fleet='.rawurlencode($p[2]??'').'#alerts')->setIcon($this->urls->getAbsoluteURL($this->urls->imagePath('vehicula','app.svg')));
        }
        $invite = $notification->getSubject() === 'invited';
		$subject = $invite ? match (substr($languageCode, 0, 2)) {
			'fr' => 'Vous êtes invité à rejoindre une flotte Vehicula',
			'de' => 'Einladung zu einer Vehicula-Flotte',
			default => 'You are invited to a Vehicula fleet',
		} : self::title($languageCode, (int)$notification->getSubjectParameters()[0]);
		return $notification->setParsedSubject($subject)
			->setLink($this->urls->linkToRouteAbsolute('vehicula.page.index').($invite ? '#dashboard' : '#alerts'))
			->setIcon($this->urls->getAbsoluteURL($this->urls->imagePath('vehicula','app.svg')));
	}
}
