<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Mail\MailboxSafety;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class CheckMailboxCredentials extends Command
{
    protected $signature = 'mailboxes:check-credentials';
    protected $description = 'Record local mailbox credential expiry reminders and pauses';

    public function handle(MailboxSafety $safety): int
    {
        $now = CarbonImmutable::now('UTC');
        DB::table('mailbox_connections')->whereNotNull('credential_expires_at')
            ->where('credential_expires_at', '<=', $now->addDays(7))
            ->orderBy('id')->chunkById(100, function ($rows) use ($safety, $now): void {
                foreach ($rows as $mailbox) {
                    DB::transaction(function () use ($safety, $now, $mailbox): void {
                        $fresh = DB::table('mailbox_connections')->where('id', $mailbox->id)->lockForUpdate()->first();
                        if ($fresh) $safety->expiry($fresh, $now);
                    });
                }
            });
        return self::SUCCESS;
    }
}
