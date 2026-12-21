<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Mail\MessageReference;
use App\Mail\SmtpHandoff;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Sendportal\Base\Models\Message;

final class ReconcileSmtpHandoffs extends Command
{
    protected $signature = 'delivery:handoffs {workspace} {--accepted= : Attempt UUID confirmed accepted by the relay}
        {--rejected= : Attempt UUID confirmed never accepted by the relay}';

    protected $description = 'List uncertain SMTP submissions or reconcile one after checking provider records';

    public function handle(): int
    {
        $workspace = filter_var($this->argument('workspace'), FILTER_VALIDATE_INT);
        if (!config('delivery.external') || !$workspace || $workspace < 1) {
            $this->error('An external deployment and valid workspace ID are required.');
            return self::FAILURE;
        }
        $holds = DB::table('smtp_handoffs')->where('workspace_id', $workspace);
        $accepted = $this->option('accepted');
        $rejected = $this->option('rejected');
        if ($accepted === null && $rejected === null) {
            $this->table(['Attempt', 'Message', 'Started (UTC)', 'Original Message-ID'],
                $holds->orderBy('started_at')->get()->map(static function ($hold) use ($workspace) {
                    $message = Message::where('workspace_id', $workspace)->find($hold->message_id);
                    return [$hold->attempt, $hold->message_id, $hold->started_at,
                        $message ? MessageReference::id($message) : 'Message unavailable'];
                }));
            return self::SUCCESS;
        }
        if (($accepted !== null && $rejected !== null) || !Str::isUuid($accepted ?? $rejected)) {
            $this->error('Specify one confirmed outcome and attempt UUID.');
            return self::FAILURE;
        }
        $hold = $holds->where('attempt', $accepted ?? $rejected)->first();
        if (!$hold) {
            $this->error('No matching attempt in this workspace.');
            return self::FAILURE;
        }

        return DB::transaction(function () use ($workspace, $hold, $accepted): int {
            $message = Message::where('workspace_id', $workspace)->lockForUpdate()->find($hold->message_id);
            DB::table('outreach_quota_lock')->where('id', 1)->lockForUpdate()->first();
            if (DB::table('workspaces')->where('id', $workspace)->lockForUpdate()->value('delivery_mode') !== 'disabled') {
                $this->error('Disable workspace delivery before resolving an attempt.');
                return self::FAILURE;
            }
            if (!$message || $message->sent_at || !SmtpHandoff::pending($message)->where('attempt', $hold->attempt)->lockForUpdate()->first()) {
                $this->error('Message missing, already submitted or attempt changed. Review manually.');
                return self::FAILURE;
            }
            if ($accepted !== null) {
                $time = CarbonImmutable::parse($hold->started_at, 'UTC');
                $message->message_id = MessageReference::id($message);
                $message->sent_at = $time;
                $message->saveOrFail();
                DB::table('audience_welcome_deliveries')->where('message_id', $message->id)
                    ->where('workspace_id', $workspace)->where('status', 'queued')
                    ->update(['status' => 'sent', 'updated_at' => now('UTC')]);
                foreach (['daily' => ['usage_date', $time->toDateString()],
                          'minute' => ['usage_minute', $time->startOfMinute()->toDateTimeString()]] as $period => [$key, $value]) {
                    $usage = DB::table("outreach_{$period}_usage");
                    $usage->insertOrIgnore([$key => $value, 'sent_count' => 0]);
                    $usage->where($key, $value)->increment('sent_count');
                }
            }
            DB::table('outreach_deferred_messages')->where('message_id', $message->id)->delete();
            SmtpHandoff::pending($message)->delete();
            $this->info($accepted !== null ? 'Submission recorded.' : 'Hold released. No retry queued by this command.');
            return self::SUCCESS;
        });
    }
}
