<?php
declare(strict_types=1);
// SPDX-FileCopyrightText: Vehicula contributors
// SPDX-License-Identifier: AGPL-3.0-or-later
namespace OCA\Vehicula\Service;
use OCP\IConfig;
use DomainException;
final class Preferences {
    public const EVENTS=['due','budget','issue','booking'];
    public function __construct(private IConfig $config){}
    public function get(string $uid): array {
        $defaults=[];foreach(self::EVENTS as $event)$defaults[$event]=['internal'=>'daily','email'=>'off'];
        $stored=json_decode($this->config->getUserValue($uid,'vehicula','preferences','{}'),true);
        return ['language'=>$this->config->getUserValue($uid,'vehicula','language','')]+(is_array($stored)?$stored:[])+$defaults;
    }
    public function set(string $uid,array $value): void {
        if (array_key_exists('language',$value)) {
            $language=$value['language'];
            if (!is_string($language) || ($language!=='' && !in_array($language,Validation::languages(),true))) throw new DomainException('invalid');
        }
        foreach(self::EVENTS as $event)foreach(['internal','email'] as $channel)if(!in_array($value[$event][$channel]??'', ['off','immediate','daily','weekly'],true))throw new DomainException('invalid');
        if (array_key_exists('language',$value)) $this->config->setUserValue($uid,'vehicula','language',$value['language']);
        $this->config->setUserValue($uid,'vehicula','preferences',json_encode(array_intersect_key($value,array_flip(self::EVENTS)),JSON_THROW_ON_ERROR));
    }
}
