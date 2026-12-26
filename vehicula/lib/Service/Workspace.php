<?php
declare(strict_types=1);
// SPDX-FileCopyrightText: Vehicula contributors
// SPDX-License-Identifier: AGPL-3.0-or-later
namespace OCA\Vehicula\Service;
use DomainException;
use OCP\IUserSession;
use OCP\IUserManager;
use OCP\IConfig;

final class Workspace {
    public function __construct(private Store $store, private IUserSession $session, private IUserManager $users, private IConfig $config, private \OCP\L10N\IFactory $languages) {}
    public function uid(): string { return $this->session->getUser()?->getUID() ?? throw new DomainException('denied'); }
    public function language(): string {
        $user=$this->session->getUser();
        if ($user) {
            $override=$this->config->getUserValue($user->getUID(),'vehicula','language','');
            if (in_array($override,Validation::languages(),true)) return $override;
        }
        $lang=substr($this->languages->getUserLanguage($user),0,2);
        return in_array($lang,Validation::languages(),true)?$lang:Validation::fallback();
    }
    public static function permissions(): array {
        $out=['manage','budget','reserveOthers','export'];
        foreach (['vehicle','task','issue','booking','expense','document','photo'] as $k) foreach (['read','create','update','delete'] as $action) $out[]="$k.$action";
        return $out;
    }
    public function access(array $rows,string $uid): array {
        $member=null;
        foreach ($rows as $r) if ($r['kind']==='grant' && $r['uid']===$uid && ($r['accepted'] ?? false)) $member=$r;
        if (!$member) return ['role'=>'none','permissions'=>[],'scope'=>[]];
        $perms=[];
        foreach ($member['roles'] as $id) $perms=array_merge($perms,$rows[$id]['permissions'] ?? []);
        foreach($perms as $p) if(str_ends_with($p,'.write')) { $perms[]=str_replace('.write','.create',$p);$perms[]=str_replace('.write','.update',$p); }
        if (($rows['settings']['owner'] ?? '')===$uid) { $perms=self::permissions();$member['scope']=[]; }
        return $member+['role'=>in_array('manage',$perms,true)?'admin':'user','permissions'=>array_values(array_unique($perms))];
    }
    public function select(string $id): void {
        $this->store->fleet=null;
        $all=$this->store->all();
        if ($id==='') {
            $summary=$this->summary();
            $id=$summary['fleets'][0]['id'] ?? '';
        }
        if ($id!=='') {
            $rows=array_filter($all,fn($r)=>($r['fleet'] ?? '')===$id);
            foreach($rows as $r) if($r['kind']==='settings') $rows['settings']=$r;
            if ($this->access($rows,$this->uid())['role']==='none') throw new DomainException('denied');
        }
        $this->store->fleet=$id;
    }
    public function summary(): array {
        $scope=$this->store->fleet; $this->store->fleet=null; $all=$this->store->all(); $this->store->fleet=$scope;
        $fleets=[]; $invitations=[];
        foreach ($all as $r) if($r['kind']==='grant' && $r['uid']===$this->uid()) {
            $f=$all[$r['fleet']] ?? null;
            if (!$f) continue;
            $entry=['id'=>$r['fleet'],'name'=>$f['organization'],'invitation'=>$r['id'],'owned'=>($f['owner'] ?? '')===$this->uid()];
            if($r['accepted']) $fleets[]=$entry; else $invitations[]=$entry;
        }
        // The first accessible fleet is the default. Older fleets predate this timestamp.
        usort($fleets, static function(array $a, array $b) use ($all): int {
            $order = ($all[$a['id']]['fleetCreatedUs'] ?? 0) <=> ($all[$b['id']]['fleetCreatedUs'] ?? 0);
            return $order ?: strcmp($a['id'], $b['id']);
        });
        return ['fleets'=>$fleets,'invitations'=>$invitations,'selected'=>$scope];
    }
    public function create(string $name): string {
        $name=trim($name); if($name===''||mb_strlen($name)>250) throw new DomainException('invalid');
        $this->store->fleet=null;
        return $this->store->change(function() use($name) {
            $id=$this->store->put('settings','',['organization'=>$name,'owner'=>$this->uid(),'fleetCreatedUs'=>(int)(microtime(true)*1000000),'limit'=>'200','language'=>$this->language()]+Fleet::DEFAULTS);
            $this->store->fleet=$id;
            $labels=match($this->language()) {
                'fr'=>['Administrateur','Conducteur'],
                'de'=>['Administrator','Fahrer'],
                default=>['Administrator','Driver']
            };
            $r=$this->store->put('role','',['title'=>$labels[0],'permissions'=>self::permissions()]);
            $this->store->put('role','',['title'=>$labels[1],'permissions'=>['vehicle.read','booking.read','booking.create','booking.update','issue.read','issue.create']]);
            $this->store->put('grant','',['uid'=>$this->uid(),'roles'=>[$r],'scope'=>[],'accepted'=>true]);
            // Assign the fleet to its own settings record.
            $this->store->fleet=null; $old=$this->store->all()[$id]; $this->store->fleet=$id;
            $this->store->put('settings','',$old,$old);
            return $id;
        });
    }
    public function accept(string $id): void {
        $this->store->fleet=null;
        $this->store->change(function($rows) use($id) {
            $r=$rows[$id] ?? throw new DomainException('missing');
            if($r['kind']!=='grant'||$r['uid']!==$this->uid()) throw new DomainException('denied');
            $this->store->put('grant','',['accepted'=>true]+$r,$r);
        });
    }
    public function saveMember(array $rows,array $item,?array $old): string {
        $kind=$old['kind'] ?? $item['kind'];
        if ($kind==='role') {
            $data=['title'=>trim($item['title'] ?? ''),'permissions'=>$item['permissions'] ?? []];
            if (!$data['title'] || mb_strlen($data['title'])>250 || !is_array($data['permissions']) || array_diff($data['permissions'],self::permissions())) throw new DomainException('invalid');
        } elseif ($kind==='vtype') {
            $data=['title'=>trim($item['title'] ?? ''),'icon'=>$item['icon'] ?? 'car'];
            if (!$data['title'] || mb_strlen($data['title'])>100 || !in_array($data['icon'],['car','van','truck','motorcycle','bike','scooter','bus','tractor'],true)) throw new DomainException('invalid');
        } else {
            $uid=$item['uid'] ?? '';
            if (isset($item['email']) && !$old) {
                $email=trim($item['email']); $matches=[];
                if (!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new DomainException('invalid');
                foreach($this->users->getByEmail($email) as $u) if($u->isEnabled()) $matches[]=$u;
                if(count($matches)!==1) throw new DomainException('accountMissing');
                $uid=$matches[0]->getUID();
            }
            $user=$this->users->get($uid);
            if(!$user || !$user->isEnabled() || ($old && $old['uid']!==$uid) || $uid===($rows['settings']['owner'] ?? '')) throw new DomainException('denied');
            $roles=$item['roles'] ?? []; $scope=$item['scope'] ?? [];
            if (!is_array($roles)||!$roles||!is_array($scope)) throw new DomainException('invalid');
            foreach($roles as $id) if(($rows[$id]['kind'] ?? '')!=='role') throw new DomainException('invalid');
            foreach($scope as $id) if(($rows[$id]['kind'] ?? '')!=='vehicle') throw new DomainException('invalid');
            foreach($rows as $r) if($r['kind']==='grant' && $r['uid']===$uid && $r['id']!==($old['id'] ?? '')) throw new DomainException('duplicate');
            $data=['uid'=>$uid,'roles'=>$roles,'scope'=>$scope,'accepted'=>$old['accepted'] ?? false];
        }
        return $this->store->put($kind,'',$data,$old);
    }
    public function members(array $rows): array {
        $members=[];
        foreach($rows as $r) if($r['kind']==='grant' && $r['accepted']) {
            $u=$this->users->get($r['uid']);
            if($u && $u->isEnabled()) $members[]=['uid'=>$r['uid'],'name'=>$u->getDisplayName(),'scope'=>$r['scope']];
        }
        return $members;
    }
    public function booking(array $rows,array $data): array {
        $a=$this->access($rows,$this->uid()); $uid=$data['borrower'];
        if($uid!==$this->uid() && !in_array('reserveOthers',$a['permissions'],true)) throw new DomainException('denied');
        $recipient=$this->access($rows,$uid);
        if($recipient['role']==='none'||!$this->users->get($uid)?->isEnabled()) throw new DomainException('denied');
        return $data;
    }
}
