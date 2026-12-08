<?php

declare(strict_types=1);

namespace App\Outreach;

use Illuminate\Support\Facades\DB;

final class ReplyState
{
    public function hasReplied(int $workspaceId, string $email): bool
    {
        return DB::table('outreach_replies')
            ->where('workspace_id', $workspaceId)
            ->where('email', strtolower(trim($email)))
            ->exists();
    }
}
