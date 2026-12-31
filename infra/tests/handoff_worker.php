<?php

// Included only by the guarded PostgreSQL handoff fixture. No network relay.
declare(strict_types=1);

use App\Mail\DispatchSubscribedMessage;
use App\Mail\SmtpHandoff;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Sendportal\Base\Models\Message;
use Symfony\Component\Process\Process;

final class FixtureDelivery implements Illuminate\Contracts\Queue\ShouldQueue
{
    public function __construct(public int $id) {}

    public function handle(DispatchSubscribedMessage $dispatcher): void
    {
        $accepted = $this->id && $dispatcher->handle(Message::findOrFail($this->id)) !== null;
        DB::table('fixture_attempts')->insert([
            'message' => $this->id, 'accepted' => (int) $accepted, 'worker' => getmypid(), 'at' => time(),
        ]);
    }
}

function runFixtureWorker(): int
{
    [$dispatcher] = fixtureDispatcher();
    app()->instance(DispatchSubscribedMessage::class, $dispatcher);
    return Artisan::call('queue:work', [
        'connection' => 'database', '--queue' => 'fixture', '--stop-when-empty' => true,
        '--sleep' => 0, '--tries' => 1,
    ]);
}

function verifyWorkerRestart(Message $fresh, Message $uncertain): void
{
    DB::table('sendportal_subscribers')->update(['unsubscribed_at' => null]);
    (require dirname(__DIR__, 2).'/database/migrations/2026_12_08_000000_create_jobs_table.php')->up();
    DB::statement('CREATE TABLE fixture_attempts (message INTEGER, accepted INTEGER, worker INTEGER, at BIGINT)');
    $queue = Queue::connection('database');
    $worker = static fn () => (new Process([PHP_BINARY, __DIR__.'/smtp_handoffs.php', '--worker']))
        ->setTimeout(30)->mustRun();
    // A sentinel proves the first worker started and then exited with pending work.
    $queue->push(new FixtureDelivery(0), '', 'fixture');
    $due = now()->addSeconds(5);
    foreach ([$fresh, $fresh, $uncertain] as $message) {
        $queue->later($due, new FixtureDelivery($message->id), '', 'fixture');
    }
    $worker();
    verifyHandoff(DB::table('jobs')->count() === 3 && !$fresh->fresh()->sent_at);
    sleep(max(0, $due->timestamp - time() + 1));
    $worker();
    $attempts = DB::table('fixture_attempts')->get();
    verifyHandoff($attempts->count() === 4 && $attempts->unique('worker')->count() === 2);
    verifyHandoff($attempts->where('message', '>', 0)->min('at') >= $due->timestamp);
    verifyHandoff($attempts->sum('accepted') === 1 && $fresh->fresh()->sent_at);
    verifyHandoff(!$uncertain->fresh()->sent_at && SmtpHandoff::pending($uncertain)->exists());
    verifyHandoff(!DB::table('jobs')->exists());
    echo "PASS delayed delivery across two worker processes, duplicate suppressed, uncertain submission still held\n";
}
