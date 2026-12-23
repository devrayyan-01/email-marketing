<?php

namespace App\Console\Commands;

use App\Services\MarketingInsights;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class WorkspaceReports extends Command
{
    protected $signature = 'marketing:reports';
    protected $description = 'Create missing weekly and monthly workspace snapshots without sending email';

    public function handle(MarketingInsights $insights): int
    {
        $now = CarbonImmutable::now('UTC');
        foreach (DB::table('workspaces')->select('id')->lazyById() as $workspace) {
            $insights->generate($workspace->id,$now);
        }
        return self::SUCCESS;
    }
}
