<?php

declare(strict_types=1);

use App\Services\WorkspaceAnalytics;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\Message;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$assert = static function (bool $condition, string $reason): void {
    if (! $condition) {
        throw new RuntimeException($reason);
    }
};

CarbonImmutable::setTestNow(CarbonImmutable::now()->startOfDay()->addHours(12));
$today = CarbonImmutable::now();
DB::beginTransaction();
$failure = null;
try {
    $workspace = random_int(900000000, 999000000);
    $other = $workspace + 1;

    $makeWorkspaceRecords = static function (int $id): array {
        $service = DB::table('sendportal_email_services')->insertGetId([
            'workspace_id' => $id, 'name' => 'Analytics acceptance', 'type_id' => 6,
            'settings' => encrypt('{}'), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $campaign = DB::table('sendportal_campaigns')->insertGetId([
            'workspace_id' => $id, 'name' => 'Analytics campaign', 'status_id' => 1,
            'email_service_id' => $service, 'subject' => 'Analytics', 'content' => '<p>Local test</p>',
            'from_name' => 'Acceptance', 'from_email' => 'sender@example.invalid',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $subscriber = DB::table('sendportal_subscribers')->insertGetId([
            'workspace_id' => $id, 'hash' => (string) Str::uuid(),
            'email' => "analytics-{$id}@example.invalid", 'created_at' => now(), 'updated_at' => now(),
        ]);
        $form = DB::table('audience_forms')->insertGetId([
            'workspace_id' => $id, 'public_id' => (string) Str::uuid(),
            'name' => 'Analytics form', 'headline' => 'Join', 'consent_text' => 'Local acceptance',
            'tag_id' => 1, 'email_service_id' => $service, 'from_name' => 'Acceptance',
            'from_email' => 'sender@example.invalid', 'created_at' => now(), 'updated_at' => now(),
        ]);

        return compact('campaign', 'subscriber', 'form');
    };

    $left = $makeWorkspaceRecords($workspace);
    $right = $makeWorkspaceRecords($other);
    $makeMessage = static function (int $id, array $records, ?CarbonImmutable $sent,
        ?CarbonImmutable $delivered = null, ?CarbonImmutable $opened = null,
        ?CarbonImmutable $clicked = null, ?CarbonImmutable $bounced = null): void {
        $message = Message::create([
            'workspace_id' => $id, 'subscriber_id' => $records['subscriber'],
            'source_type' => Campaign::class, 'source_id' => $records['campaign'],
            'recipient_email' => "analytics-{$id}@example.invalid",
            'subject' => 'Analytics', 'from_name' => 'Acceptance',
            'from_email' => 'sender@example.invalid',
        ]);
        DB::table('sendportal_messages')->where('id', $message->id)->update([
            'sent_at' => $sent, 'delivered_at' => $delivered,
            'opened_at' => $opened, 'clicked_at' => $clicked, 'bounced_at' => $bounced,
        ]);
    };
    $makeConsent = static function (int $id, array $records, CarbonImmutable $requested,
        ?CarbonImmutable $confirmed, int $sequence): void {
        DB::table('audience_consents')->insert([
            'workspace_id' => $id, 'form_id' => $records['form'],
            'email' => "analytics-{$id}-{$sequence}@example.invalid",
            'status' => $confirmed ? 'confirmed' : 'pending',
            'requested_at' => $requested, 'confirmed_at' => $confirmed,
            'consent_text' => 'Local acceptance', 'created_at' => now(), 'updated_at' => now(),
        ]);
    };

    $makeMessage($workspace, $left, $today->subDay(), $today, $today, $today);
    $makeMessage($workspace, $left, $today, bounced: $today);
    $makeMessage($workspace, $left, $today->subDays(10), $today->subDays(9));
    $makeMessage($workspace, $left, $today->subDays(40));
    $makeMessage($other, $right, $today, $today, $today, $today);
    DB::table('sendportal_messages')->where('workspace_id', $workspace)->whereNotNull('clicked_at')
        ->update(['unsubscribed_at' => $today, 'complained_at' => $today]);
    $makeConsent($workspace, $left, $today->subDay(), $today, 1);
    $makeConsent($workspace, $left, $today, null, 2);
    $makeConsent($workspace, $left, $today->subDays(10), $today, 3);
    $makeConsent($other, $right, $today, $today, 1);

    $analytics = app(WorkspaceAnalytics::class);
    $seven = $analytics->data($workspace, 7);
    $rates = $seven['rate_comparison'];
    $assert($rates['current']['sent'] === 2 && $rates['current']['rates'] === array_fill_keys(
        ['delivered', 'opened', 'clicked', 'optouts', 'complained', 'bounced'], 50.0
    ), 'current radar rates must use the same sent-message denominator');
    $assert($rates['previous']['sent'] === 1 && $rates['previous']['rates']['delivered'] === 100.0
        && $rates['previous']['rates']['bounced'] === 0.0, 'previous period radar included the wrong records');
    $assert($analytics->data($other, 7)['rate_comparison']['previous']['rates']['opened'] === null,
        'a period without sends must have unavailable rates');
    $assert($seven['days'] === 7 && count($seven['daily']) === 7, 'seven-day series length is wrong');
    $assert($seven['daily'][6]['date'] === $today->format('Y-m-d'), 'series is not chronological');
    $assert($seven['daily'][5]['sent'] === 1 && $seven['daily'][6]['sent'] === 1, 'sent events are on the wrong days');
    $assert($seven['daily'][6]['delivered'] === 1 && $seven['daily'][6]['opened'] === 1, 'delivery events are on the wrong day');
    $assert($seven['daily'][6]['submitted'] === 1 && $seven['daily'][6]['confirmed'] === 2, 'consent event dates were collapsed');
    $assert($seven['kpis']['sent'] === 2 && $seven['kpis']['delivered'] === 1 &&
        $seven['kpis']['bounced'] === 1, 'seven-day campaign totals are wrong');
    $assert($seven['kpis']['delivery_rate'] === 50.0 && $seven['kpis']['open_rate'] === 50.0 &&
        $seven['kpis']['click_rate'] === 50.0, 'campaign cohort rates are wrong');
    $assert($seven['conversions']['submitted'] === 2 && $seven['conversions']['confirmed'] === 2 &&
        $seven['conversions']['cohort_confirmed'] === 1 && $seven['conversions']['confirmation_rate'] === 50.0,
        'form event and cohort conversion rates are wrong');
    $assert(count($seven['forms']) === 1 && $seven['forms'][0]['id'] === $left['form'] &&
        $seven['forms'][0]['submitted'] === 2 && $seven['forms'][0]['confirmed'] === 1,
        'form breakdown mixed event and cohort counts');
    $assert(count($seven['campaigns']) === 1 && $seven['campaigns'][0]['id'] === $left['campaign'] &&
        $seven['campaigns'][0]['sent'] === 2 && $seven['campaigns'][0]['delivery_rate'] === 50.0,
        'campaign breakdown is wrong');

    $thirty = $analytics->data($workspace, 30);
    $ninety = $analytics->data($workspace, 90);
    $assert(count($thirty['daily']) === 30 && $thirty['kpis']['sent'] === 3 &&
        $thirty['conversions']['submitted'] === 3, 'thirty-day filter omitted older events');
    $assert(count($ninety['daily']) === 90 && $ninety['kpis']['sent'] === 4,
        'ninety-day filter omitted older campaign events');
    $assert($analytics->data($workspace, 13)['days'] === 30, 'invalid days filter was not normalized');

    $rightOnly = $analytics->data($other, 7);
    $assert($rightOnly['kpis']['sent'] === 1 && $rightOnly['conversions']['submitted'] === 1 &&
        count($rightOnly['forms']) === 1 && $rightOnly['forms'][0]['id'] === $right['form'] &&
        count($rightOnly['campaigns']) === 1 && $rightOnly['campaigns'][0]['id'] === $right['campaign'],
        'analytics leaked records between workspaces');

    $userId = DB::table('users')->insertGetId([
        'name' => 'Analytics report test', 'email' => Str::uuid().'@example.invalid',
        'password' => Str::random(32), 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('workspaces')->insert(['id' => $workspace, 'owner_id' => $userId, 'name' => 'Report test']);
    DB::table('workspace_users')->insert(['workspace_id' => $workspace, 'user_id' => $userId, 'role' => 'owner']);
    $user = App\Models\User::findOrFail($userId);
    $user->current_workspace_id = $workspace;
    $report = static function (string $metric, array $filters) use ($user) {
        $request = Illuminate\Http\Request::create('/analytics/records/'.$metric, 'GET', $filters);
        $request->setUserResolver(static fn () => $user);
        return app(App\Http\Controllers\AnalyticsRecordsController::class)($request, $metric)->getData()['records'];
    };
    $makeMessage($workspace, $left, $today->subDays(20), opened: $today);
    $combined = $report('all', ['all' => 1]);
    $assert($combined->total() === 6 && $combined->getCollection()->where('kind', 'contact')->count() === 1,
        'combined records must list each workspace message and contact once');
    $assert($report('all', ['all' => 1, 'q' => "analytics-{$other}"])->total() === 0,
        'combined record search included a different workspace');
    $assert($report('opened', ['days' => 7])->total() === 2, 'event report omitted a late open');
    $assert($report('opened', ['days' => 7, 'basis' => 'sent'])->total() === 1, 'open rate report used the event date instead of the send date');
    foreach ($rates['current']['counts'] as $metric => $count) {
        $assert($report($metric, ['days' => 7, 'basis' => 'sent'])->total() === $count, 'radar drill-down mismatch: '.$metric);
    }
    $assert($report('sent', ['months' => 6, 'recipient' => "analytics-{$other}@example.invalid"])->total() === 0, 'recipient report crossed workspace boundaries');
    $assert($report('sent', ['all' => 1])->total() === 5, 'all-time record count was limited by date or included foreign messages');
    $day = ['day' => $today->toDateString(), 'days' => 7];
    $assert($report('sent', $day)->total() === 1, 'daily sends included another date or workspace');
    $assert($report('opened', $day)->total() === 2, 'daily opens must use the open date');
    $assert($report('opened', ['day' => $today->subDay()->toDateString()])->total() === 0, 'empty day included opens from another date');

    $address = 'Selected+chart@example.invalid';
    DB::table('sendportal_messages')->where('workspace_id', $workspace)->whereNotNull('clicked_at')
        ->update(['recipient_email' => $address]);
    $selection = $analytics->data($workspace, 7, strtolower($address));
    $assert($selection['kpis']['sent'] === 2, 'the picker filtered a workspace summary');
    $assert($selection['rate_comparison']['current']['sent'] === 1
        && $selection['rate_comparison']['current']['rates']['clicked'] === 100.0
        && $selection['rate_comparison']['previous']['sent'] === 0, 'recipient cohorts used the wrong denominator');
    foreach ($selection['rate_comparison']['current']['counts'] as $metric => $count) {
        $assert($report($metric, ['days' => 7, 'basis' => 'sent', 'recipient' => strtolower($address)])->total() === $count,
            'recipient drill-down mismatch: '.$metric);
    }
    $request = Illuminate\Http\Request::create('/performance/recipients/'.$workspace, 'GET', ['q' => 'selected+']);
    $request->setUserResolver(static fn () => $user);
    $matches = app(App\Http\Controllers\WorkspaceActivityController::class)
        ->recipients($request, App\Models\Workspace::findOrFail($workspace))->getData(true);
    $assert($matches === ['addresses' => [strtolower($address)], 'next' => null], 'recipient search returned the wrong workspace addresses');

    // One existing submission plus two sent and four unsent messages in the other workspace.
    foreach ([$today, $today, null, null, null, null] as $sentAt) {
        $makeMessage($other, $right, $sentAt);
    }
    $signals = app(App\Services\WorkspaceActivity::class)->snapshot($other);
    $assert($signals['messages'] === 7 && $signals['submitted'] === 3, 'signal marks must use the full workspace message population');

    $geo = App\Services\LeadGeography::class;
    $assert($geo::summary($workspace)['unknown'] === 1, 'unknown lead location was inferred');
    $geo::storeCountry($workspace, "analytics-{$workspace}@example.invalid", $geo::validateCountry('uk'));
    $geo::storeCountry($other, "analytics-{$other}@example.invalid", $geo::validateCountry('United States'));
    $mapped = $geo::summary($workspace);
    $assert(array_keys($mapped['countries']) === ['GB'] && $mapped['unknown'] === 0, 'geography exposed another workspace or omitted the UK');
    $assert($geo::leads($workspace, 'GB')->pluck('id')->all() === [$left['subscriber']],
        'country details did not match the lead represented on the map');
    $assert($geo::leads($workspace, 'US')->isEmpty(), 'country detail exposed a different workspace');
    $assert($mapped['countries']['GB']['leads'] === 1 && $mapped['countries']['GB']['sent'] === 5, 'geography counted messages as leads');

} catch (Throwable $e) {
    $failure = $e;
} finally {
    DB::rollBack();
    CarbonImmutable::setTestNow();
}
if ($failure) {
    fwrite(STDERR, 'analytics acceptance failed: '.$failure->getMessage()."\n");
    exit(1);
}
echo "analytics acceptance passed\n";
