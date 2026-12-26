<?php
declare(strict_types=1);
// SPDX-FileCopyrightText: Vehicula contributors
// SPDX-License-Identifier: AGPL-3.0-or-later
namespace OCA\Vehicula\BackgroundJob;
use OCA\Vehicula\Service\{Store,Workspace,Fleet,Preferences};
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\TimedJob;
use OCP\{IConfig,IUserManager,IURLGenerator};
use OCP\Notification\IManager;
use OCP\Mail\IMailer;
use OCP\Util;
use Psr\Log\LoggerInterface;
final class Reminders extends TimedJob {
 public function __construct(ITimeFactory $time,private Store $store,private Workspace $workspace,private Preferences $preferences,private IConfig $config,private IUserManager $users,private IManager $notifications,private IMailer $mailer,private IURLGenerator $urls,private LoggerInterface $logger){parent::__construct($time);$this->setInterval(300);}
 protected function run($argument): void {
  $this->store->fleet=null;$all=$this->store->all();
  foreach($all as $cfg)if($cfg['kind']==='settings'&&isset($cfg['fleet'])){
   $rows=array_filter($all,fn($r)=>($r['fleet']??'')===$cfg['fleet']);$rows['settings']=$cfg;$cfg+=Fleet::DEFAULTS;
   $now=new \DateTime('now',new \DateTimeZone($cfg['zone']));$date=$now->format('Y-m-d');$year=$now->format('Y');$cutoff=(clone $now)->modify('+'.$cfg['reminder'].' days')->format('Y-m-d');
   $events=[];$spent=[];
   foreach($rows as $r){
    $vehicle=$r['kind']==='vehicle'?$r['id']:$r['vehicle'];$v=$rows[$vehicle]??[];
    if(($v['status']??'')!=='sold'){
     if($r['kind']==='vehicle'&&!empty($r['expiry'])&&$r['expiry']<=$cutoff)$events[]=['due',$vehicle,'insurance-'.$r['id'].'-'.$r['expiry']];
     if($r['kind']==='task'&&$r['status']!=='done'&&((!empty($r['date'])&&$r['date']<=$cutoff)||($r['threshold']!==''&&($v['mileage']??0)>=$r['threshold'])))$events[]=['due',$vehicle,'task-'.$r['id'].'-'.$r['date'].'-'.$r['threshold']];
    }
    if($r['kind']==='issue'&&$r['status']!=='done')$events[]=['issue',$vehicle,$r['id'].'-'.$r['rev']];
    if($r['kind']==='booking'&&$r['end']>=$date&&$r['date']<=$cutoff)$events[]=['booking',$vehicle,$r['id'].'-'.$r['rev'],$r['borrower']];
    if($r['kind']==='expense'||($r['kind']==='task'&&$r['status']==='done')){
     $when=$r['kind']==='task'?$r['finished']:$r['date'];if(str_starts_with($when,$year))$spent[$vehicle]=($spent[$vehicle]??0)+(int)round((float)$r['cost']*100);
    }
   }
   foreach($rows as $v)if($v['kind']==='vehicle'&&($v['budget']??0)>0)foreach([80,100] as $limit)if(($spent[$v['id']]??0)>=(int)round((float)$v['budget']*100)*$limit/100)$events[]=['budget',$v['id'],$year.'-'.$v['id'].'-'.$limit];
   if((float)$cfg['budget']>0)foreach([80,100]as $limit)if(array_sum($spent)>=(int)round((float)$cfg['budget']*100)*$limit/100)$events[]=['budget','',$year.'-global-'.$limit];
   if($cfg['email']) {
    $key='fleetmail_'.substr(hash('sha256',$cfg['fleet']),0,24);
    if($this->config->getAppValue('vehicula',$key,'')!==$date) {
     $count=count(array_filter($events,fn($e)=>$e[0]==='due'));
     if($count)try {
      $subject=\OCA\Vehicula\Notification\Notifier::title($cfg['language'],$count);
      $msg=$this->mailer->createMessage()->setSubject($subject)->setFrom([Util::getDefaultEmailAddress('vehicula')=>'Vehicula'])->setTo([$cfg['email']])->setPlainBody($subject."\n".$this->urls->linkToRouteAbsolute('vehicula.page.index').'?fleet='.rawurlencode($cfg['fleet']).'#alerts');
      if(!$this->mailer->send($msg))$this->config->setAppValue('vehicula',$key,$date);
     }catch(\Throwable $e){$this->logger->warning('Vehicula shared summary failed',['exception'=>$e]);}
    }
   }
   foreach($rows as $member)if($member['kind']==='grant'&&$member['accepted']){
    $uid=$member['uid'];$user=$this->users->get($uid);if(!$user||!$user->isEnabled())continue;
    $access=$this->workspace->access($rows,$uid);$prefs=$this->preferences->get($uid);
    foreach(Preferences::EVENTS as $type)foreach(['internal','email']as $channel){
     $mode=$prefs[$type][$channel];if($mode==='off'||($type==='budget'&&!in_array('budget',$access['permissions'],true)))continue;
     $key=substr(hash('sha256',$cfg['fleet'].$type.$channel),0,32);$record=json_decode($this->config->getUserValue($uid,'vehicula','sent_'.$key,'{}'),true);$last=$record['at']??0;
     if(($mode==='daily'&&time()-$last<86400)||($mode==='weekly'&&time()-$last<604800))continue;
     $eligible=array_values(array_filter($events,function($e)use($type,$access,$uid,$record,$mode){
      if($e[0]!==$type||($access['scope']&&!in_array($e[1],$access['scope'],true))||($type==='booking'&&$e[3]!==$uid))return false;
      if($type==='due'&&!in_array(str_starts_with($e[2],'task-')?'task.read':'vehicle.read',$access['permissions'],true))return false;
      if($type==='booking'&&!in_array('booking.read',$access['permissions'],true))return false;
      if($type==='issue'&&!in_array('issue.read',$access['permissions'],true))return false;
      return (in_array($type,['due','issue'],true)&&in_array($mode,['daily','weekly'],true))||!in_array($e[2],$record['ids']??[],true);
     }));
     if(!$eligible)continue;
     try{
      $lang=$this->config->getUserValue($uid,'core','lang','en');$label=\OCA\Vehicula\Notification\Notifier::eventLabel($lang,$type);
      $subject='Vehicula · '.$cfg['organization'].' · '.$label.' ('.count($eligible).')';
      if($channel==='internal')$this->notifications->notify($this->notifications->createNotification()->setApp('vehicula')->setUser($uid)->setObject('fleet',$cfg['fleet'].'-'.$type)->setDateTime($now)->setSubject('digest',[$cfg['organization'],count($eligible),$cfg['fleet'],$type]));
      else{
       if(!$user->getEMailAddress())continue;
       $message=$this->mailer->createMessage()->setSubject($subject)->setFrom([Util::getDefaultEmailAddress('vehicula')=>'Vehicula'])->setTo([$user->getEMailAddress()])->setPlainBody($subject."\n".$this->urls->linkToRouteAbsolute('vehicula.page.index').'?fleet='.rawurlencode($cfg['fleet']).'#alerts');
       if($this->mailer->send($message))continue;
      }
      $this->config->setUserValue($uid,'vehicula','sent_'.$key,json_encode(['at'=>time(),'ids'=>array_values(array_unique(array_merge($record['ids']??[],array_column($eligible,2))))]));
     }catch(\Throwable $e){$this->logger->warning('Vehicula notification failed',['exception'=>$e]);}
    }
   }
  }
 }
}
