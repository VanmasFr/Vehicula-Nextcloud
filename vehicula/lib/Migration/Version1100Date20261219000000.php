<?php
declare(strict_types=1);
// SPDX-FileCopyrightText: Vehicula contributors
// SPDX-License-Identifier: AGPL-3.0-or-later
namespace OCA\Vehicula\Migration;
use Closure;
use OCA\Vehicula\Service\Store;
use OCA\Vehicula\Service\Workspace;
use OCP\IGroupManager;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;
final class Version1100Date20261219000000 extends SimpleMigrationStep {
    public function __construct(private Store $store,private IGroupManager $groups) {}
    public function postSchemaChange(IOutput $output,Closure $schemaClosure,array $options): void {
        $this->store->change(function($rows) {
            if(!isset($rows['settings']) || isset($rows['settings']['fleet'])) return;
            $admins=$this->groups->get('admin')?->getUsers() ?? [];
            if(!$admins) throw new \RuntimeException('A Nextcloud administrator is required for migration.');
            $owner=reset($admins)->getUID(); $roles=[];
            $this->store->fleet='settings';
            foreach(['admin','manager','user','guest'] as $name) {
                $perms=Workspace::permissions();
                if($name==='manager') $perms=array_values(array_diff($perms,['manage']));
                if($name==='guest') $perms=array_values(array_filter($perms,fn($p)=>str_ends_with($p,'.read')||in_array($p,['export'],true)));
                if($name==='user') $perms=array_values(array_filter($perms,fn($p)=>str_ends_with($p,'.read')||in_array($p,['export','task.update','issue.create','issue.update','booking.create','booking.update','document.create','document.update','photo.create','photo.update'],true)));
                $roles[$name]=$this->store->put('role','',['title'=>ucfirst($name),'permissions'=>$perms]);
            }
            $members=[];
            foreach($rows as $r) {
                if($r['kind']==='settings') $r=['owner'=>$owner,'organization'=>($r['organization'] ?? '') ?: 'Vehicula','limit'=>'200']+$r;
                if($r['kind']==='grant') {
                    // In 1.0, an empty scope could also result from deleting the last assigned vehicle.
                    if(in_array($r['role'],['guest','user'],true) && !$r['scope']) $r['scope']=['removed'];
                    $r['roles']=[$roles[$r['role']]]; unset($r['role']);$r['accepted']=true; $members[]=$r['uid'];
                }
                if($r['kind']==='vehicle') $r['soldDate']='';
                if($r['kind']==='booking') $r['borrower']='';
                $this->store->put($r['kind'],$r['vehicle'],$r,$r);
            }
            foreach($admins as $u) if(!in_array($u->getUID(),$members,true)) $this->store->put('grant','',['uid'=>$u->getUID(),'roles'=>[$roles['admin']],'scope'=>[],'accepted'=>true]);
            $this->store->fleet=null;
        });
    }
}
