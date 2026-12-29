<?php
// Only run in the temporary, network-isolated external_boot fixture.
declare(strict_types=1);

use App\Mail\MessageReference;
use App\Mail\OutreachSenderContext;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Sendportal\Base\Factories\MailAdapterFactory;
use Sendportal\Base\Models\EmailService;
use Sendportal\Base\Models\EmailServiceType;
use Sendportal\Base\Models\Message;
use Sendportal\Base\Services\Messages\MessageTrackingOptions;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (getenv('ISOLATED_MAIL_FIXTURE') !== '1' || !config('delivery.external')
    || gethostbyname('smtp.fixture.org') !== '127.0.0.1' || config('app.url') !== 'https://campaigns.sender.org') exit(2);
set_exception_handler(static function (Throwable $e): void {
    fwrite(STDERR, 'Test failed in '.basename($e->getFile()).' at line '.$e->getLine().' '.get_class($e).PHP_EOL);
    exit(1);
});

if (DB::getDriverName() === 'sqlite') {
    DB::statement('PRAGMA journal_mode=WAL');
    DB::statement('CREATE TABLE IF NOT EXISTS conversation_outbox (message_id INTEGER, workspace_id INTEGER)');
    DB::statement('CREATE TABLE IF NOT EXISTS workspace_send_controls (workspace_id INTEGER PRIMARY KEY, daily_cap INTEGER, paused BOOLEAN)');
    DB::statement('CREATE TABLE IF NOT EXISTS workspaces (id INTEGER PRIMARY KEY, delivery_mode TEXT)');
    DB::table('workspaces')->insertOrIgnore(['id'=>1]);
    if (!Illuminate\Support\Facades\Schema::hasTable('smtp_handoffs')) {
        foreach (glob(dirname(__DIR__, 2).'/database/migrations/*_smtp_handoffs.php') as $migration) {
            (require $migration)->up();
        }
    }
}

$key = openssl_pkey_new(['private_key_bits'=>2048]);
$csr = openssl_csr_new(['commonName'=>'smtp.fixture.org'],$key);
$cert = openssl_csr_sign($csr,null,$key,1,['digest_alg'=>'sha256']);
openssl_x509_export_to_file($cert,sys_get_temp_dir().'/test-mail-ca.pem');
openssl_pkey_export_to_file($key,sys_get_temp_dir().'/test-mail-key.pem');
$context = stream_context_create(['ssl'=>[
    'local_cert'=>sys_get_temp_dir().'/test-mail-ca.pem', 'local_pk'=>sys_get_temp_dir().'/test-mail-key.pem', 'verify_peer'=>false,
]]);
$server = stream_socket_server('tcp://127.0.0.1:0',$code,$error,STREAM_SERVER_BIND|STREAM_SERVER_LISTEN,$context);
$port = (int) explode(':',stream_socket_get_name($server,false))[1];
$oauth = in_array('--oauth', $argv, true);
$implicit = in_array('--smtps', $argv, true);
$noAuth = in_array('--no-auth', $argv, true);
$noTls = in_array('--no-tls', $argv, true);
$lost = in_array('--lost', $argv, true);
$reject = in_array('--reject', $argv, true);
$interrupt = in_array('--interrupt', $argv, true);
$recover = in_array('--recover', $argv, true);
$recipient = 'reader@recipient.org';
$from = 'news@sender.org';
$policy = ['mode'=>'pilot','pilot'=>[$recipient],'workspaces'=>[1=>[
    'endpoints'=>['smtp.fixture.org:'.$port],'from'=>[$from],'reply_to'=>['replies@sender.org'],
]]];
$policy['workspaces'][1]['oauth2']['campaigns'] = ['username'=>'test','endpoint'=>'smtp.fixture.org:'.$port];
config(['delivery.policy'=>sys_get_temp_dir().'/test-policy.json']);
file_put_contents(config('delivery.policy'), json_encode($policy));
Illuminate\Support\Facades\DB::table('workspaces')->where('id',1)->update(['delivery_mode'=>'pilot']);
$service = new EmailService();
$service->workspace_id = 1;
$service->type_id = EmailServiceType::SMTP;
$pass = bin2hex(random_bytes(16));
if ($oauth) file_put_contents(sys_get_temp_dir().'/smtp-1-campaigns.token',$pass);
$service->settings = ['host'=>'smtp.fixture.org','port'=>$port,'username'=>'test','password'=>$oauth ? 'campaigns' : $pass,'encryption'=>$oauth ? 'oauth2' : ($implicit ? 'smtps' : 'tls')];
$factory = app(MailAdapterFactory::class);
$mailer = $factory->adapter($service);
$source = new Message(['workspace_id'=>1,'hash'=>bin2hex(random_bytes(20)),'recipient_email'=>$recipient]);
$source->id = match (true) {
    $interrupt || $recover => 27, $noAuth => 25, $noTls => 26, $implicit => 24, $reject => 23, $lost => 22, $oauth => 21, default => 20,
};
$send = fn ($address) => $mailer->send($from,'QA',$address,'Test',new MessageTrackingOptions(),'<p>Local test</p>');
try {
    $send('stranger@recipient.org');
    exit(3);
} catch (DomainException) {}
if ($recover) {
    // This is a separate PHP process. No SMTP listener should be needed.
    fclose($server);
    $pending = App\Mail\SmtpHandoff::pending($source);
    $attempt = $pending->value('attempt');
    if (!$attempt) exit(14);
    try {
        OutreachSenderContext::withReplyTo('replies@sender.org', fn () => $send($recipient), $source);
        exit(15);
    } catch (DomainException $error) {
        if (!str_contains($error->getMessage(), 'reconciliation') || $pending->value('attempt') !== $attempt) exit(16);
    }
    echo "PASS replacement PHP process kept the original hold and blocked a second SMTP submission\n";
    exit(0);
}
// Never share the PostgreSQL session between the local mail fixture and the worker.
if (DB::getDriverName() === 'pgsql') DB::disconnect();
$pid = pcntl_fork();
if ($pid === -1) exit(4);
if (!$pid) {
    $client = stream_socket_accept($server,12);
    if (!$client) exit(5);
    stream_set_timeout($client,12);
    $tls = $implicit && stream_socket_enable_crypto($client,true,STREAM_CRYPTO_METHOD_TLS_SERVER);
    if ($implicit && !$tls) exit(11);
    fwrite($client,"220 local fixture\r\n");
    $auth = false;
    while (($line = fgets($client)) !== false) {
        if (str_starts_with($line,'EHLO ')) {
            fwrite($client, ($noTls || ($tls && $noAuth)) ? "250 local\r\n"
                : ($tls ? "250-local\r\n250 AUTH PLAIN XOAUTH2\r\n" : "250-local\r\n250 STARTTLS\r\n"));
        } elseif (($noAuth || $noTls) && preg_match('/^(MAIL|AUTH|RCPT|DATA)/', $line)) {
            exit(12);
        } elseif (trim($line) === 'QUIT') {
            fwrite($client,"221 Bye\r\n");
            exit(($noAuth || $noTls) ? 0 : 7);
        } elseif (trim($line) === 'STARTTLS') {
            fwrite($client,"220 Ready\r\n");
            $tls = stream_socket_enable_crypto($client,true,STREAM_CRYPTO_METHOD_TLS_SERVER);
        } elseif ($oauth && str_starts_with($line,'AUTH XOAUTH2 ')) {
            $auth = $tls && str_contains(base64_decode(trim(substr($line,13))), "auth=Bearer ".$pass);
            fwrite($client,$auth ? "235 OK\r\n" : "535 refused\r\n");
        } elseif (!$oauth && str_starts_with($line,'AUTH PLAIN ')) {
            $auth = $tls && str_ends_with(base64_decode(trim(substr($line,11))), "test\0".$pass);
            fwrite($client,$auth ? "235 OK\r\n" : "535 refused\r\n");
        } elseif ($reject && str_starts_with($line,'RCPT TO:')) {
            fwrite($client,"450 Please retry later\r\n");
            exit(0);
        } elseif (trim($line) === 'DATA' && $auth) {
            fwrite($client,"354 Continue\r\n");
            $body = '';
            while (($row = fgets($client)) !== false && $row !== ".\r\n") $body .= $row;
            foreach (['List-Unsubscribe-Post: List-Unsubscribe=One-Click','https://campaigns.sender.org/mail/unsubscribe/',
                'Reply-To: replies@sender.org',MessageReference::id($source)] as $expected) {
                if (!str_contains($body,$expected)) exit(6);
            }
            if ($lost) exit(0);
            fwrite($client,"250 accepted\r\n");
            exit(0);
        } else {
            fwrite($client,"250 OK\r\n");
        }
    }
    exit(($noAuth || $noTls) && !stream_get_meta_data($client)['timed_out'] ? 0 : 7);
}
DB::beginTransaction();
try {
    $id = OutreachSenderContext::withReplyTo('replies@sender.org',fn () => $send($recipient),$source);
    if ($lost || $reject || $id !== MessageReference::id($source)) exit(8);
    if ($interrupt) {
        pcntl_waitpid($pid, $status);
        if (!pcntl_wifexited($status) || pcntl_wexitstatus($status)) exit(17);
        // End this disposable worker after SMTP acceptance, before the sent transaction commits.
        exit(86);
    }
} catch (Symfony\Component\Mailer\Exception\TransportExceptionInterface $error) {
    if (!$lost && !$reject && !$noAuth && !$noTls) throw $error;
} finally {
    DB::rollBack(); // Simulate a worker lost after acceptance but before marking sent.
}
pcntl_waitpid($pid,$status);
if (!pcntl_wifexited($status) || pcntl_wexitstatus($status)) exit(8);
if ($noAuth || $noTls) {
    if (DB::table('smtp_handoffs')->where('message_id',$source->id)->exists()) exit(10);
    echo "PASS blocked before envelope when ".($noAuth ? "authentication" : "TLS")." unavailable\n";
    exit(0);
}
if ($reject) {
    if (DB::table('smtp_handoffs')->where('message_id',$source->id)->exists()) exit(10);
    echo "PASS Temporary recipient rejection leaves message retryable\n";
    exit(0);
}
if (!Illuminate\Support\Facades\Schema::hasTable('smtp_handoffs')
    || !DB::table('smtp_handoffs')->where('message_id',$source->id)->where('workspace_id',1)->exists()) {
    throw new LogicException('Lost the accepted handoff on rollback');
}
fclose($server);
try {
    OutreachSenderContext::withReplyTo('replies@sender.org', fn () => $send($recipient), $source);
    throw new LogicException('Duplicate handoff allowed');
} catch (DomainException $error) {
    if (!str_contains($error->getMessage(), 'reconciliation')) throw $error;
}
echo $lost ? "PASS Lost SMTP response blocks a second submission\n"
    : "PASS SMTP handoff survives rollback and blocks a duplicate before reconnecting\n";
file_put_contents(config('delivery.policy'),'{"mode":"disabled"}');
try {
    $send($recipient);
    exit(9);
} catch (DomainException) {}
echo ($oauth ? 'XOAUTH2 ' : 'PLAIN ')."PASS SMTP pilot restriction, ".($implicit ? 'implicit TLS' : 'STARTTLS').", authentication, headers, message ID and hot stop\n";
