<?php
// Only run in the temporary, network-isolated external_boot fixture.
declare(strict_types=1);

use App\Mail\MessageReference;
use App\Mail\OutreachSenderContext;
use Illuminate\Contracts\Console\Kernel;
use Sendportal\Base\Factories\MailAdapterFactory;
use Sendportal\Base\Models\EmailService;
use Sendportal\Base\Models\EmailServiceType;
use Sendportal\Base\Models\Message;
use Sendportal\Base\Services\Messages\MessageTrackingOptions;

require '/var/www/html/vendor/autoload.php';
$app = require '/var/www/html/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (getenv('ISOLATED_MAIL_FIXTURE') !== '1' || !config('delivery.external')
    || gethostbyname('smtp.fixture.org') !== '127.0.0.1' || config('app.url') !== 'https://campaigns.sender.org') exit(2);
set_exception_handler(static function (Throwable $e): void {
    fwrite(STDERR, 'Test failed at line '.$e->getLine().' '.get_class($e).PHP_EOL);
    exit(1);
});

$key = openssl_pkey_new(['private_key_bits'=>2048]);
$csr = openssl_csr_new(['commonName'=>'smtp.fixture.org'],$key);
$cert = openssl_csr_sign($csr,null,$key,1,['digest_alg'=>'sha256']);
openssl_x509_export_to_file($cert,'/tmp/test-mail-ca.pem');
openssl_pkey_export_to_file($key,'/tmp/test-mail-key.pem');
$context = stream_context_create(['ssl'=>[
    'local_cert'=>'/tmp/test-mail-ca.pem', 'local_pk'=>'/tmp/test-mail-key.pem', 'verify_peer'=>false,
]]);
$server = stream_socket_server('tcp://127.0.0.1:0',$code,$error,STREAM_SERVER_BIND|STREAM_SERVER_LISTEN,$context);
$port = (int) explode(':',stream_socket_get_name($server,false))[1];
$oauth = in_array('--oauth', $argv, true);
$recipient = 'reader@recipient.org';
$from = 'news@sender.org';
$policy = ['mode'=>'pilot','pilot'=>[$recipient],'workspaces'=>[1=>[
    'endpoints'=>['smtp.fixture.org:'.$port],'from'=>[$from],'reply_to'=>['replies@sender.org'],
]]];
$policy['workspaces'][1]['oauth2']['campaigns'] = ['username'=>'test','endpoint'=>'smtp.fixture.org:'.$port];
config(['delivery.policy'=>'/tmp/test-policy.json']);
file_put_contents(config('delivery.policy'), json_encode($policy));
Illuminate\Support\Facades\DB::table('workspaces')->where('id',1)->update(['delivery_mode'=>'pilot']);
$service = new EmailService();
$service->workspace_id = 1;
$service->type_id = EmailServiceType::SMTP;
$pass = bin2hex(random_bytes(16));
if ($oauth) file_put_contents('/tmp/smtp-1-campaigns.token',$pass);
$service->settings = ['host'=>'smtp.fixture.org','port'=>$port,'username'=>'test','password'=>$oauth ? 'campaigns' : $pass,'encryption'=>$oauth ? 'oauth2' : 'tls'];
$factory = app(MailAdapterFactory::class);
$mailer = $factory->adapter($service);
$source = new Message(['workspace_id'=>1,'id'=>20,'hash'=>bin2hex(random_bytes(20)),'recipient_email'=>$recipient]);
$send = fn ($address) => $mailer->send($from,'QA',$address,'Test',new MessageTrackingOptions(),'<p>Local test</p>');
try {
    $send('stranger@recipient.org');
    exit(3);
} catch (DomainException) {}
$pid = pcntl_fork();
if ($pid === -1) exit(4);
if (!$pid) {
    $client = stream_socket_accept($server,12);
    if (!$client) exit(5);
    stream_set_timeout($client,12);
    fwrite($client,"220 local fixture\r\n");
    $tls = $auth = false;
    while (($line = fgets($client)) !== false) {
        if (str_starts_with($line,'EHLO ')) {
            fwrite($client,$tls ? "250-local\r\n250 AUTH PLAIN XOAUTH2\r\n" : "250-local\r\n250 STARTTLS\r\n");
        } elseif (trim($line) === 'STARTTLS') {
            fwrite($client,"220 Ready\r\n");
            $tls = stream_socket_enable_crypto($client,true,STREAM_CRYPTO_METHOD_TLS_SERVER);
        } elseif ($oauth && str_starts_with($line,'AUTH XOAUTH2 ')) {
            $auth = $tls && str_contains(base64_decode(trim(substr($line,13))), "auth=Bearer ".$pass);
            fwrite($client,$auth ? "235 OK\r\n" : "535 refused\r\n");
        } elseif (!$oauth && str_starts_with($line,'AUTH PLAIN ')) {
            $auth = $tls && str_ends_with(base64_decode(trim(substr($line,11))), "test\0".$pass);
            fwrite($client,$auth ? "235 OK\r\n" : "535 refused\r\n");
        } elseif (trim($line) === 'DATA' && $auth) {
            fwrite($client,"354 Continue\r\n");
            $body = '';
            while (($row = fgets($client)) !== false && $row !== ".\r\n") $body .= $row;
            foreach (['List-Unsubscribe-Post: List-Unsubscribe=One-Click','https://campaigns.sender.org/mail/unsubscribe/',
                'Reply-To: replies@sender.org',MessageReference::id($source)] as $expected) {
                if (!str_contains($body,$expected)) exit(6);
            }
            fwrite($client,"250 accepted\r\n");
            exit(0);
        } else {
            fwrite($client,"250 OK\r\n");
        }
    }
    exit(7);
}
$id = OutreachSenderContext::withReplyTo('replies@sender.org',fn () => $send($recipient),$source);
pcntl_waitpid($pid,$status);
if (!pcntl_wifexited($status) || pcntl_wexitstatus($status) || $id !== MessageReference::id($source)) exit(8);
file_put_contents(config('delivery.policy'),'{"mode":"disabled"}');
try {
    $send($recipient);
    exit(9);
} catch (DomainException) {}
echo ($oauth ? 'XOAUTH2 ' : 'PLAIN ')."PASS SMTP pilot restriction, STARTTLS, authentication, headers, message ID and hot stop\n";
