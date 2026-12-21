<?php

declare(strict_types=1);

namespace App\Mail;

use DomainException;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Sendportal\Base\Models\Message;

final class SmtpHandoff
{
    public static function pending(Message $message): Builder
    {
        return DB::table('smtp_handoffs')->where('message_id', $message->id)
            ->where('workspace_id', $message->workspace_id);
    }

    public static function reserve(Message $message): void
    {
        // Autocommit on a separate connection so the hold survives a worker
        // crash, a lost final response, or rollback of the main transaction.
        $default = DB::getDefaultConnection();
        config(['database.connections.smtp_journal' => config("database.connections.$default")]);
        $inserted = DB::connection('smtp_journal')->table('smtp_handoffs')->insertOrIgnore([
            'message_id' => $message->id,
            'workspace_id' => $message->workspace_id,
            'attempt' => (string) Str::uuid(),
            'started_at' => now('UTC'),
        ]);
        if ($inserted !== 1) {
            throw new DomainException('SMTP handoff requires reconciliation.');
        }
    }
}
