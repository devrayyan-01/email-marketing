<?php

declare(strict_types=1);

// Synthetic history only. This file never queues or delivers a message.
use App\Models\User;
use App\Models\Workspace;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Sendportal\Base\Models\Campaign;

require __DIR__.'/../../vendor/autoload.php';
(require __DIR__.'/../../bootstrap/app.php')->make(Kernel::class)->bootstrap();

if (getenv('QA_SIMULATION') !== '1' || config('app.url') !== 'https://localhost:19443') {
    fwrite(STDERR, "Refusing to run outside the isolated QA installation.\n");
    exit(2);
}
set_exception_handler(static function (Throwable $e): void {
    fwrite(STDERR, $e->getMessage().PHP_EOL);
    exit(1);
});
$target = filter_var($argv[1] ?? '10000', FILTER_VALIDATE_INT);
if (! in_array($target, [10000, 50000], true) || count($argv) > 2) {
    fwrite(STDERR, "Usage: php infra/tests/marketing_volume.php [10000|50000]\n");
    exit(2);
}
if ($target === 10000 && DB::table('sendportal_subscribers')->where('email', 'qa-lead-050000@example.test')->exists()) {
    throw new RuntimeException('Use a fresh QA instance to measure the smaller dataset.');
}
$password = @file_get_contents('/run/secrets/qa-password');
if ($password === false || strlen(trim($password)) < 12) {
    fwrite(STDERR, "A QA password of at least 12 characters is required at /run/secrets/qa-password.\n");
    exit(2);
}
$passwordHash = Hash::make(trim($password));
unset($password);

$owner = User::where('email', 'owner@example.test')->sole();
$workspace = Workspace::where('owner_id', $owner->id)->where('name', 'Business')->sole();
$workspaceId = $workspace->id;
$service = DB::table('sendportal_email_services')->where('workspace_id', $workspaceId)
    ->where('name', 'Local preview')->sole();
if ((int) $service->type_id !== 6) {
    throw new RuntimeException('Business needs the Local preview SMTP service.');
}
$now = CarbonImmutable::now('UTC');
$prefix = 'QA volume';
$countries = ['US', 'GB', 'CA', 'AU', 'DE', 'FR', 'IN', 'PK', 'AE', 'SG', 'NL', 'ZA'];
$listNames = ['Prospects', 'Trial interest', 'Newsletter', 'Customers', 'Reengagement'];
$subjects = ['A better way to plan', 'A practical update', 'Ideas for your team', 'Your monthly digest', 'What is new'];

// Fixed identities make a rerun safe and leave other workspace fixtures alone.
DB::transaction(function () use ($workspaceId, $passwordHash, $now): void {
    for ($i = 1; $i <= 24; $i++) {
        $email = sprintf('qa-user-%02d@example.test', $i);
        $name = sprintf('QA %s %02d', $i <= 4 ? 'Reviewer' : 'Member', $i);
        $user = User::where('email', $email)->first();
        if ($user && $user->name !== $name) {
            throw new RuntimeException("Unexpected existing account: {$email}");
        }
        if (! $user) {
            $user = User::create(['name' => $name, 'email' => $email, 'password' => $passwordHash,
                'email_verified_at' => $now]);
            $user->current_workspace_id = $workspaceId;
            $user->save();
        }
        $role = $i <= 4 ? 'reviewer' : 'member';
        $membership = DB::table('workspace_users')->where('workspace_id', $workspaceId)
            ->where('user_id', $user->id)->first();
        if ($membership && $membership->role !== $role) {
            throw new RuntimeException("Unexpected membership for {$email}");
        }
        if (! $membership) {
            DB::table('workspace_users')->insert(['workspace_id' => $workspaceId, 'user_id' => $user->id,
                'role' => $role, 'created_at' => $now, 'updated_at' => $now]);
        }
    }
});

$listIds = [];
foreach ($listNames as $name) {
    $fullName = "{$prefix} - {$name}";
    $existing = DB::table('sendportal_tags')->where('workspace_id', $workspaceId)->where('name', $fullName)->first();
    $listIds[] = $existing ? $existing->id : DB::table('sendportal_tags')->insertGetId([
        'workspace_id' => $workspaceId, 'name' => $fullName, 'created_at' => $now, 'updated_at' => $now,
    ]);
}

for ($start = 1; $start <= $target; $start += 500) {
    $end = min($target, $start + 499);
    $first = sprintf('qa-lead-%06d@example.test', $start);
    $last = sprintf('qa-lead-%06d@example.test', $end);
    $existing = DB::table('sendportal_subscribers')->where('workspace_id', $workspaceId)
        ->whereBetween('email', [$first, $last])->pluck('email')->flip();
    $rows = [];
    for ($i = $start; $i <= $end; $i++) {
        $email = sprintf('qa-lead-%06d@example.test', $i);
        if ($existing->has($email)) continue;
        $created = $now->subDays(1 + (($i * 37) % 540))->subHours($i % 24);
        $rows[] = ['workspace_id' => $workspaceId, 'hash' => (string) Str::uuid(), 'email' => $email,
            'first_name' => 'Lead', 'last_name' => sprintf('%06d', $i),
            'meta' => json_encode(['country_code' => $countries[($i * 7) % count($countries)],
                'source' => ['organic', 'webinar', 'referral', 'paid', 'event'][$i % 5]], JSON_THROW_ON_ERROR),
            'unsubscribed_at' => $i % 47 === 0 ? $created->addDays(18) : null,
            'created_at' => $created, 'updated_at' => $created];
    }
    if ($rows) DB::table('sendportal_subscribers')->insert($rows);
    $ids = DB::table('sendportal_subscribers')->where('workspace_id', $workspaceId)
        ->whereBetween('email', [$first, $last])->get(['id', 'email']);
    $tagRows = [];
    foreach ($ids as $lead) {
        $i = (int) substr($lead->email, 8, 6);
        $tagRows[] = ['tag_id' => $listIds[$i % 5], 'subscriber_id' => $lead->id,
            'created_at' => $now, 'updated_at' => $now];
    }
    // The pair is unique in SendPortal; repeat runs leave membership untouched.
    DB::table('sendportal_tag_subscriber')->insertOrIgnore($tagRows);
    if ($end % 5000 === 0 || $end === $target) echo "Leads: {$end}/{$target}\n";
}

$campaignIds = [];
for ($c = 0; $c < 63; $c++) {
    $isDraft = $c >= 60;
    $date = $now->subDays(1 + (($c * 11) % 500))->subHours($c % 18);
    $name = sprintf('%s - %s %02d', $prefix, $isDraft ? 'Draft' : 'Campaign', $c + 1);
    $subject = $subjects[$c % count($subjects)].' #'.($c + 1);
    $existing = DB::table('sendportal_campaigns')->where('workspace_id', $workspaceId)->where('name', $name)->first();
    if ($existing && ((int) $existing->status_id !== ($isDraft ? 1 : 4)
        || (int) $existing->email_service_id !== (int) $service->id)) {
        throw new RuntimeException("Unexpected existing campaign: {$name}");
    }
    $campaignIds[$c] = $existing ? $existing->id : DB::table('sendportal_campaigns')->insertGetId([
        'workspace_id' => $workspaceId, 'name' => $name, 'subject' => $subject,
        'status_id' => $isDraft ? 1 : 4, 'email_service_id' => $service->id,
        'from_name' => 'QA Business', 'from_email' => 'qa-business@example.test',
        'content' => '<p>Historical simulation for {{first_name}}.</p>',
        'send_to_all' => false, 'save_as_draft' => $isDraft,
        'created_at' => $date, 'updated_at' => $date,
    ]);
}

// A lead receives one historical message and 65% receive a second, spread over 60 campaigns.
// Campaign transactions permit a safe restart after interruption or a 10k to 50k scale change.
for ($c = 0; $c < 60; $c++) {
    $campaignId = $campaignIds[$c];
    $expected = 0;
    for ($i = 1; $i <= $target; $i++) {
        if (($i - 1) % 60 === $c || ($i % 100 < 65 && ($i + 17) % 60 === $c)) $expected++;
    }
    $current = DB::table('sendportal_messages')->where('workspace_id', $workspaceId)
        ->where('source_type', Campaign::class)->where('source_id', $campaignId)->count();
    if ($current && DB::table('sendportal_messages')->where('workspace_id', $workspaceId)
        ->where('source_type', Campaign::class)->where('source_id', $campaignId)
        ->where(function ($query): void {
            $query->whereRaw('recipient_email !~ ?', ['^qa-lead-[0-9]{6}@example[.]test$'])
                ->orWhereRaw('from_email IS DISTINCT FROM ?', ['qa-business@example.test']);
        })->exists()) {
        throw new RuntimeException('Refusing to replace non-fixture messages in '.$campaignId);
    }
    if ($current === $expected) continue;
    DB::transaction(function () use ($c, $campaignId, $workspaceId, $target, $now, $subjects): void {
        // Remove only this fixture campaign's previous synthetic history.
        DB::table('outreach_events')->where('workspace_id', $workspaceId)->where('provider', 'qa-volume')
            ->whereIn('message_id', DB::table('sendportal_messages')->select('id')
                ->where('workspace_id', $workspaceId)->where('source_type', Campaign::class)
                ->where('source_id', $campaignId))->delete();
        DB::table('sendportal_messages')->where('workspace_id', $workspaceId)
            ->where('source_type', Campaign::class)->where('source_id', $campaignId)->delete();
        $indexBatch = [];
        $write = static function (array $indexes) use ($workspaceId, $campaignId, $c, $now, $subjects): void {
            if (! $indexes) return;
            $emails = array_map(static fn (int $i): string => sprintf('qa-lead-%06d@example.test', $i), $indexes);
            $leads = DB::table('sendportal_subscribers')->where('workspace_id', $workspaceId)
                ->whereIn('email', $emails)->get(['id', 'email', 'created_at'])->keyBy('email');
            if ($leads->count() !== count($indexes)) throw new RuntimeException('Lead batch is incomplete.');
            $rows = [];
            foreach ($indexes as $i) {
                $email = sprintf('qa-lead-%06d@example.test', $i);
                $sent = $now->subDays(1 + (($c * 11) % 500))->subHours(($i * 13) % 24)->subMinutes($i % 60);
                $joined = CarbonImmutable::parse($leads[$email]->created_at);
                if ($sent <= $joined) $sent = $joined->addHours(1 + $i % 12);
                $bounce = $i % 43 === 0;
                $delivered = ! $bounce && $i % 29 !== 0;
                $opened = $delivered && $i % 5 < 2;
                $clicked = $opened && $i % 11 < 3;
                $rows[] = ['hash' => (string) Str::uuid(), 'workspace_id' => $workspaceId,
                    'subscriber_id' => $leads[$email]->id,
                    'source_type' => Campaign::class, 'source_id' => $campaignId,
                    'recipient_email' => $email, 'subject' => $subjects[$c % count($subjects)].' #'.($c + 1),
                    'from_name' => 'QA Business', 'from_email' => 'qa-business@example.test',
                    'sent_at' => $sent, 'delivered_at' => $delivered ? $sent->addMinutes(1 + $i % 20) : null,
                    'opened_at' => $opened ? $sent->addHours(1 + $i % 30) : null,
                    'clicked_at' => $clicked ? $sent->addHours(2 + $i % 30) : null,
                    'bounced_at' => $bounce ? $sent->addMinutes(2 + $i % 10) : null,
                    'unsubscribed_at' => $delivered && $i % 101 === 0 ? $sent->addDays(1) : null,
                    'complained_at' => $delivered && $i % 401 === 0 ? $sent->addDays(1) : null,
                    'created_at' => $sent, 'updated_at' => $sent];
            }
            DB::table('sendportal_messages')->insert($rows);
        };
        for ($i = 1; $i <= $target; $i++) {
            if (($i - 1) % 60 === $c || ($i % 100 < 65 && ($i + 17) % 60 === $c)) {
                $indexBatch[] = $i;
                if (count($indexBatch) === 200) { $write($indexBatch); $indexBatch = []; }
            }
        }
        $write($indexBatch);
        $events = [];
        DB::table('sendportal_messages')->where('workspace_id', $workspaceId)
            ->where('source_type', Campaign::class)->where('source_id', $campaignId)
            ->select(['id', 'recipient_email', 'sent_at'])->orderBy('id')
            ->chunkById(200, function ($messages) use (&$events, $workspaceId): void {
                foreach ($messages as $message) {
                    $i = (int) substr($message->recipient_email, 8, 6);
                    if ($i % 89 !== 0) continue;
                    $when = CarbonImmutable::parse($message->sent_at)->addHours(4 + $i % 36);
                    $events[] = ['provider' => 'qa-volume', 'external_event_id' => 'qa-volume-'.$message->id,
                        'workspace_id' => $workspaceId, 'message_id' => $message->id,
                        'event_type' => 'reply', 'occurred_at' => $when,
                        'reply_from' => $message->recipient_email, 'reply_subject' => 'Re: Your update',
                        'reply_text' => ['Thanks for the information.', 'Please send more details.', 'Let us talk next week.'][$i % 3],
                        'created_at' => $when];
                }
                if (count($events) >= 100) { DB::table('outreach_events')->insert($events); $events = []; }
            });
        if ($events) DB::table('outreach_events')->insert($events);
    });
    if (($c + 1) % 10 === 0) echo 'Historical campaigns: '.($c + 1)."/60\n";
}

// Model a single opt-out after the last historical send. Limit corrections to
// this fixture, including the case where a second run added later messages.
DB::transaction(function () use ($workspaceId): void {
    DB::update(<<<'SQL'
        WITH history AS (
            SELECT id, row_number() OVER (PARTITION BY subscriber_id ORDER BY sent_at DESC, id DESC) AS position
            FROM sendportal_messages
            WHERE workspace_id = ? AND from_email = 'qa-business@example.test'
              AND recipient_email ~ '^qa-lead-[0-9]{6}@example[.]test$'
        )
        UPDATE sendportal_messages AS m SET
            unsubscribed_at = CASE WHEN h.position = 1 THEN least(m.unsubscribed_at, now()) END
        FROM history AS h WHERE m.id = h.id AND m.unsubscribed_at IS NOT NULL
            AND (h.position > 1 OR m.unsubscribed_at > now())
        SQL, [$workspaceId]);
    DB::update(<<<'SQL'
        UPDATE sendportal_subscribers AS s
        SET unsubscribed_at = least(now(), greatest(h.last_send + interval '1 hour', h.opt_out, s.unsubscribed_at))
        FROM (
            SELECT subscriber_id, max(sent_at) AS last_send, max(unsubscribed_at) AS opt_out
            FROM sendportal_messages WHERE workspace_id = ? AND from_email = 'qa-business@example.test'
            GROUP BY subscriber_id
        ) AS h
        WHERE s.workspace_id = ? AND s.id = h.subscriber_id AND s.email ~ '^qa-lead-[0-9]{6}@example[.]test$'
          AND (s.unsubscribed_at IS NOT NULL OR h.opt_out IS NOT NULL)
        SQL, [$workspaceId, $workspaceId]);
    DB::table('outreach_events')->where('workspace_id', $workspaceId)->where('provider', 'qa-volume')
        ->where('occurred_at', '>', now())->update(['occurred_at' => now(), 'created_at' => now()]);
});

$leadCount = DB::table('sendportal_subscribers')->where('workspace_id', $workspaceId)
    ->whereBetween('email', ['qa-lead-000001@example.test', sprintf('qa-lead-%06d@example.test', $target)])->count();
$messageCount = DB::table('sendportal_messages')->where('workspace_id', $workspaceId)
    ->where('source_type', Campaign::class)->whereIn('source_id', array_slice($campaignIds, 0, 60))->count();
$replyCount = DB::table('outreach_events')->where('workspace_id', $workspaceId)->where('provider', 'qa-volume')->count();
$invalidDates = DB::table('sendportal_messages as m')->join('sendportal_subscribers as s', 's.id', '=', 'm.subscriber_id')
    ->where('m.workspace_id', $workspaceId)->where('m.source_type', Campaign::class)
    ->whereIn('m.source_id', array_slice($campaignIds, 0, 60))
    ->where(function ($query): void {
        $query->whereColumn('m.sent_at', '<=', 's.created_at')
            ->orWhereColumn('m.sent_at', '>=', 's.unsubscribed_at')
            ->orWhere('m.sent_at', '>', now());
    })->count();
if ($leadCount !== $target || $messageCount !== (int) ($target * 1.65) || $invalidDates !== 0) {
    throw new RuntimeException("Fixture verification failed: leads={$leadCount}, messages={$messageCount}, invalid_dates={$invalidDates}");
}
echo "QA volume ready: {$leadCount} leads, 24 users, 5 lists, 60 sent campaigns, 3 drafts, {$messageCount} sent messages, {$replyCount} replies; {$invalidDates} invalid send dates.\n";
