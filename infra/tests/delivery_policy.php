<?php
declare(strict_types=1);

use App\Mail\DeliveryPolicy;

require dirname(__DIR__,2).'/app/Mail/DeliveryPolicy.php';

function outcome(bool $expected, Closure $run): void {
    try {
        $run();
        $actual = true;
    } catch (DomainException) {
        $actual = false;
    }
    if ($expected !== $actual) throw new LogicException('Unexpected policy result on line '.debug_backtrace()[0]['line']);
}

$from = 'news@sender.org';
$to = 'reader@recipient.org';
$service = ['host'=>'smtp.sender.org', 'port'=>587, 'encryption'=>'tls', 'username'=>'user', 'password'=>bin2hex(random_bytes(16))];
$rules = ['mode'=>'pilot', 'pilot'=>[$to], 'workspaces'=>[2=>[
    'endpoints'=>['smtp.sender.org:587','smtp.sender.org:465'], 'from'=>[$from], 'reply_to'=>['replies@sender.org'],
]]];
$policy = new DeliveryPolicy($rules);
outcome(true, fn () => $policy->service(2,$service));
outcome(true, fn () => $policy->service(2,['port'=>465,'encryption'=>'smtps']+$service));
foreach ([['port'=>25],['host'=>'localhost'],['host'=>'smtp.sender.org.evil.org'],['host'=>'127.0.0.1'],['encryption'=>'none'],['password'=>'']] as $override) {
    outcome(false, fn () => $policy->service(2,$override+$service));
}
outcome(false, fn () => $policy->service(3,$service));
outcome(true, fn () => $policy->envelope(2,$from,$to,'replies@sender.org'));
outcome(false, fn () => $policy->envelope(2,$from,$to,'elsewhere@sender.org'));
outcome(false, fn () => $policy->envelope(3,$from,$to,null));
outcome(false, fn () => $policy->envelope(2,'other@sender.org',$to,null));
outcome(false, fn () => $policy->envelope(2,$from,'other@recipient.org',null));
foreach (['disabled','typo',null] as $mode) {
    outcome(false, fn () => (new DeliveryPolicy(['mode'=>$mode]+$rules))->recipient($to));
}
$live = new DeliveryPolicy(['mode'=>'live','feedback_verified'=>true,'authentication_verified'=>true]+$rules);
outcome(false, fn () => (new DeliveryPolicy(['mode'=>'live']+$rules))->recipient($to));
outcome(true, fn () => $live->recipient('other@recipient.org'));
foreach (['nope','x@fake.test','x@localhost','x@domain.invalid','x@sub.example.com',"x@a.org\r\n"] as $bad) {
    outcome(false, fn () => $live->recipient($bad));
}
$rules['workspaces'][2]['oauth2']['marketing'] = ['username'=>'user','endpoint'=>'smtp.sender.org:587'];
$oauth = ['encryption'=>'oauth2','password'=>'marketing']+$service;
$bound = new DeliveryPolicy($rules);
outcome(true, fn () => $bound->service(2,$oauth));
outcome(false, fn () => $bound->service(2,['username'=>'wrong']+$oauth));
outcome(false, fn () => $bound->service(2,['port'=>465]+$oauth));
outcome(false, fn () => $bound->service(2,['password'=>'unknown']+$oauth));
echo "PASS SMTP endpoints, TLS, sender, reply address, workspace isolation, pilot, live and reserved domains\n";
