<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class RemindConversationOwners extends Command
{
    protected $signature = 'conversations:remind';
    protected $description = 'Create due conversation reminders for assigned workspace members';

    public function handle(): int
    {
        DB::table('conversation_crm')->whereNotNull('assignee_id')->where('remind_at', '<=', now('UTC'))
            ->orderBy('id')->chunkById(100, function ($rows): void {
                foreach ($rows as $row) DB::transaction(function () use ($row): void {
                    $current = DB::table('conversation_crm')->where('id', $row->id)->lockForUpdate()->first();
                    if (!$current || !$current->remind_at || $current->remind_at > now('UTC')) return;
                    DB::table('conversation_items')->insert([
                        'workspace_id' => $current->workspace_id, 'subscriber_id' => $current->subscriber_id,
                        'author_id' => $current->assignee_id, 'kind' => 'alert',
                        'body' => 'Follow-up reminder due for the assigned teammate.',
                        'created_at' => now('UTC'), 'updated_at' => now('UTC'),
                    ]);
                    DB::table('conversation_crm')->where('id', $row->id)->update(['remind_at' => null, 'updated_at' => now('UTC')]);
                });
            });
        return self::SUCCESS;
    }
}
