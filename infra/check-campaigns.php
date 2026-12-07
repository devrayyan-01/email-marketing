<?php

// Exercise the real campaign pipeline against Mailpit using only synthetic, tagged contacts.
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\CampaignStatus;
use Sendportal\Base\Models\EmailService;
use Sendportal\Base\Models\EmailServiceType;
use Sendportal\Base\Models\Subscriber;
use Sendportal\Base\Models\Tag;
use Sendportal\Base\Services\Campaigns\CampaignDispatchService;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
set_exception_handler(static function (Throwable $e): void {
    fwrite(STDERR, $e->getMessage().PHP_EOL);
    exit(1);
});

$owner = User::where('email', 'owner@example.test')->firstOrFail();
$run = bin2hex(random_bytes(6));
$expected = [];
$subjects = [];
$campaigns = [];

DB::transaction(function () use ($owner, $run, &$expected, &$subjects, &$campaigns) {
    foreach (['Business', 'Agency'] as $name) {
        $workspace = $owner->workspaces()->where('owner_id', $owner->id)->where('name', $name)->sole();
        $service = EmailService::where('workspace_id', $workspace->id)->where('name', 'Local preview')->sole();
        if ($service->type_id !== EmailServiceType::SMTP || $service->settings !== ['host' => 'mailpit', 'port' => 1025]) {
            throw new RuntimeException('This test requires the local SMTP capture service.');
        }
        $tag = Tag::forceCreate(['workspace_id' => $workspace->id, 'name' => 'Pilot '.$run]);
        $contacts = [];
        foreach (['active', 'shared', 'opted-out'] as $kind) {
            $contacts[$kind] = Subscriber::forceCreate([
                'workspace_id' => $workspace->id,
                'email' => $kind.'-'.$run.'@example.test',
                'unsubscribed_at' => $kind === 'opted-out' ? now() : null,
            ]);
            $tag->subscribers()->attach($contacts[$kind]->id);
        }
        $subject = $name.' local pilot '.$run;
        $subjects[] = $subject;
        $campaign = Campaign::create([
            'workspace_id' => $workspace->id, 'name' => $subject, 'subject' => $subject,
            'from_name' => $name, 'from_email' => strtolower($name).'@example.test',
            'content' => '<p>Local preview for {{email}}.</p><a href="{{unsubscribe_url}}">Unsubscribe</a>',
            'email_service_id' => $service->id, 'status_id' => CampaignStatus::STATUS_QUEUED,
            'scheduled_at' => now(), 'send_to_all' => false, 'save_as_draft' => false,
        ]);
        $campaign->tags()->attach($tag->id);
        app(CampaignDispatchService::class)->handle($campaign);
        $campaigns[] = $campaign;
        if ($campaign->messages()->count() !== 2) {
            throw new RuntimeException('Expected exactly two eligible messages in the queue.');
        }
        if ($name === 'Business') {
            // The database worker cannot see these jobs until the transaction commits.
            $contacts['shared']->update(['unsubscribed_at' => now()]);
        } else {
            $expected[] = $subject.'|'.$contacts['shared']->email;
        }
        $expected[] = $subject.'|'.$contacts['active']->email;
    }
});

sort($expected);
$deadline = time() + 40;
do {
    $items = Http::timeout(5)->get('http://mailpit:8025/preview-inbox/api/v1/search', ['query' => 'subject:'.$run])
        ->throw()->json('messages');
    $received = [];
    foreach ($items as $item) {
        if (in_array($item['Subject'], $subjects, true)) {
            foreach ($item['To'] as $to) {
                $received[] = $item['Subject'].'|'.$to['Address'];
            }
        }
    }
    sort($received);
    $sent = array_sum(array_map(fn ($campaign) => $campaign->messages()->whereNotNull('sent_at')->count(), $campaigns));
    // The final Agency job was queued after the Business opt-out job, on the same worker.
    if ($received === $expected && $sent === count($expected)) {
        echo "PASS: both workspaces received only their expected previews, including the workspace-specific opt-out.\n";
        exit(0);
    }
    if (array_diff($received, $expected)) {
        throw new RuntimeException('A suppressed test address received a campaign.');
    }
    usleep(300000);
} while (time() < $deadline);
throw new RuntimeException('Timed out waiting for the expected three messages in the local inbox.');
