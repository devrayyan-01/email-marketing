<?php

declare(strict_types=1);

namespace App\Mail;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class DeliverabilityHolds
{
    public function check(int $workspace, string $email, CarbonImmutable $now): ?array
    {
        $hold = DB::table('outreach_temporary_holds')->where('workspace_id', $workspace)
            ->where('email', strtolower(trim($email)))->where('held_until', '>', $now)->first();
        return $hold ? ['reason' => 'temporary_bounce', 'retry_at' => CarbonImmutable::parse($hold->held_until)] : null;
    }
}
