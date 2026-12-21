<?php

declare(strict_types=1);

use App\Mail\DeliveryPolicy;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Sendportal\Base\Models\EmailService;
use Sendportal\Base\Models\EmailServiceType;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
set_exception_handler(static function (Throwable $e): void {
    fwrite(STDERR, "Preflight stopped. Check database, configuration and secret file permissions.\n");
    exit(1);
});

$checks = [];
$url = (string) config('app.url');
$host = (string) parse_url($url, PHP_URL_HOST);
$owner = (string) config('delivery.owner');
$checks['external profile'] = config('delivery.external') === true && $app->environment('production') && !config('app.debug');
$checks['public HTTPS origin'] = DeliveryPolicy::publicName($host) && $url === 'https://'.$host;
$checks['owner identity'] = filter_var($owner, FILTER_VALIDATE_EMAIL) && DeliveryPolicy::publicName(substr(strrchr($owner,'@'),1));
$checks['private setup and callbacks'] = !config('sendportal-host.web_setup') && !config('sendportal-host.auth.register')
    && !config('sendportal-host.native_webhooks');
$checks['session protection'] = config('session.secure') && config('session.encrypt') && config('session.driver') === 'database';
$checks['persistent work queue'] = config('queue.default') === 'database' && config('cache.default') === 'database';
$checks['database separation'] = config('database.default') === 'pgsql' && config('database.connections.pgsql.database') === 'marketing'
    && !DB::selectOne('SELECT rolsuper FROM pg_roles WHERE rolname = current_user')->rolsuper;
$checks['independent keys'] = str_starts_with((string) config('app.key'), 'base64:')
    && strlen((string) base64_decode(substr(config('app.key'),7), true)) === 32
    && strlen((string) config('outreach.webhook_secret')) >= 32
    && strlen((string) config('broadcasting.connections.reverb.secret')) >= 32
    && count(array_unique([config('app.key'), config('outreach.webhook_secret'), config('broadcasting.connections.reverb.secret')])) === 3;
$checks['sending limits'] = config('outreach.daily_limit') > 0 && config('outreach.minute_limit') > 0;
$rules = json_decode((string) @file_get_contents(config('delivery.policy')), true);
$mode = $rules['mode'] ?? '';
$checks['operator policy'] = in_array($mode, ['disabled','pilot','live'], true);
if (!in_array('--bootstrap', $argv, true)) {
    $checks['live mode selected'] = $mode === 'live';
    $checks['provider authentication and feedback verified by operator'] = ($rules['feedback_verified'] ?? false) === true
        && ($rules['authentication_verified'] ?? false) === true;
    $checks['workspace live mode selected'] = DB::table('workspaces')->where('delivery_mode', 'live')
        ->whereIn('id', EmailService::query()->select('workspace_id'))->exists();
    $checks['campaign service exists'] = EmailService::query()->exists();
    $checks['system mail configured'] = DeliveryPolicy::publicName((string) config('mail.mailers.smtp.host'))
        && config('mail.mailers.smtp.require_tls') && config('mail.mailers.smtp.username') && config('mail.mailers.smtp.password')
        && filter_var(config('mail.from.address'), FILTER_VALIDATE_EMAIL);
    foreach (EmailService::query()->cursor() as $service) {
        $ok = (int) $service->type_id === EmailServiceType::SMTP;
        try {
            $policy = DeliveryPolicy::current();
            $policy->service((int) $service->workspace_id, $service->settings);
            if (strtolower($service->settings['encryption']) === 'oauth2') {
                $policy->accessToken((int) $service->workspace_id, $service->settings);
            }
        } catch (DomainException) {
            $ok = false;
        }
        $checks['service '.(int)$service->id.' endpoint and sender policy'] = $ok && !empty($rules['workspaces'][$service->workspace_id]['from']);
    }
    foreach (['jobs','failed_jobs','outreach_deferred_messages','smtp_handoffs'] as $table) {
        echo $table.' awaiting review: '.DB::table($table)->count().PHP_EOL;
    }
    $checks['SMTP handoffs reconciled'] = !DB::table('smtp_handoffs')->exists();
    $checks['failed queue reviewed'] = !DB::table('failed_jobs')->exists();
}
foreach ($checks as $name=>$ok) echo ($ok ? 'PASS ' : 'BLOCKED ').$name.PHP_EOL;
echo "Configuration checks only. No provider contacted.\n";
exit(in_array(false, $checks, true) ? 1 : 0);
