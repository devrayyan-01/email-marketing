<?php

declare(strict_types=1);

use App\Http\Controllers\NotificationController;
use App\Services\NotificationFeed;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$user = App\Models\User::where('email', 'owner@example.test')->firstOrFail();
Auth::setUser($user);
$workspace = $user->currentWorkspaceId();
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
function verify($condition, $why) {
    if (!$condition) throw new RuntimeException($why);
}
set_exception_handler(static function (Throwable $e): void {
    fwrite(STDERR, $e->getMessage().PHP_EOL);
    exit(1);
});
DB::beginTransaction();
try {
    $message = DB::table('sendportal_messages')->where('workspace_id', $workspace)->whereNotNull('sent_at')->first();
    $reply = function ($space) use ($message) {
        return DB::table('outreach_events')->insertGetId([
            'workspace_id' => $space, 'event_type' => 'reply', 'message_id' => $message->id,
            'reply_subject' => 'Test <reply> '.$space, 'reply_from' => 'person@example.test',
            'occurred_at' => now(), 'provider' => 'test', 'external_event_id' => bin2hex(random_bytes(12)),
        ]);
    };
    $id = $reply($workspace);
    $other = $reply($workspace + 100000);
    $res = $kernel->handle(Request::create('/notifications?filter=replies'));
    verify($res->getStatusCode() === 200, 'Notifications route missing or failed');
    verify(str_contains($res->getContent(), 'Test &lt;reply&gt; '.$workspace), 'Scoped and escaped reply missing');
    verify(!str_contains($res->getContent(), 'Test &lt;reply&gt; '.($workspace + 100000)), 'Cross-workspace reply leaked');
    $feed = new NotificationFeed($workspace, $user->id);
    verify($feed->items('messages')->where('activity.event_key', 'sent:'.$message->id)->exists(), 'Missing sent email');
    $controller = app(NotificationController::class);
    $post = Request::create('/notifications', 'POST');
    $post->setUserResolver(fn () => $user);
    foreach ([[$workspace, $other], [$workspace + 100000, $other]] as [$space, $foreign]) {
        try {
            $controller->open($post, $space, 'reply:'.$foreign);
            throw new RuntimeException('Out of scope event accepted');
        } catch (HttpException $e) {
            verify(in_array($e->getStatusCode(), [403,404]), 'Unexpected HTTP error');
        }
    }
    $redirect = $controller->open($post, $workspace, 'reply:'.$id);
    verify($redirect->getTargetUrl() === route('replies.show', $id), 'Wrong destination');
    verify(!$feed->items('unread')->where('activity.event_key', 'reply:'.$id)->exists(), 'Read did not stick');
    verify((new NotificationFeed($workspace, $user->id+10000))->items('unread')->where('activity.event_key','reply:'.$id)->exists(), 'Read leaked to another user');
    for ($i = 0; $i < 25; $i++) $reply($workspace);
    foreach (NotificationFeed::FILTERS as $filter) {
        $total = $feed->items($filter)->count();
        $full = $feed->items($filter)->limit(30)->orderByDesc('event_time')->orderByDesc('record_id')
            ->orderByDesc('activity.event_key')->pluck('activity.event_key');
        $paged = $feed->page($filter, 2, 15);
        verify($paged->total() === $total, 'Wrong total for '.$filter);
        verify($paged->pluck('event_key')->all() === $full->slice(15, 15)->values()->all(), 'Wrong second page for '.$filter);
        verify($feed->latest($filter, 5)->pluck('activity.event_key')->all() === $full->take(5)->all(),
            'Wrong recent order for '.$filter);
    }
    verify($feed->badgeCount() === min(100, $feed->items('unread')->count()), 'Badge count mismatch');
    $feed->markAllRead();
    verify($feed->badgeCount() === 0, 'Read-all badge not cleared');
    $feed->markAllRead();
    verify(!$feed->items('unread')->exists(), 'Unread after marking all');
    $new = $reply($workspace);
    verify($feed->badgeCount() === 1, 'Badge did not refresh after new activity');
    verify($feed->items('unread')->value('activity.event_key') === 'reply:'.$new, 'Later reply not unread');
    echo "Notification filtering, access, routing, read isolation and new activity passed.\n";
} finally {
    DB::rollBack();
}
