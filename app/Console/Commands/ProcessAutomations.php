<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Automation\Engine;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class ProcessAutomations extends Command
{
    protected $signature = 'automations:process';
    protected $description = 'Enroll list members and advance due automation steps';

    public function handle(): int
    {
        $failed = false;
        foreach (DB::table('automations')->where('active',true)->where('is_template',false)->lazyById(50) as $flow) {
            try {
                DB::transaction(function () use ($flow): void {
                    $current = DB::table('automations')->where('id',$flow->id)->where('active',true)
                        ->where('is_template',false)->sharedLock()->first();
                    if ($current) Engine::enroll($current);
                },3);
                $due = DB::table('automation_runs')->where('automation_id',$flow->id)
                    ->where('version_paused',false)->whereIn('status',['running','waiting','queued','paused'])->where('due_at','<=',now('UTC'))
                    ->orderBy('due_at')->orderBy('id')->limit(300)->pluck('id');
                foreach ($due as $id) {
                    try {
                        Engine::tick($id);
                    } catch (\Throwable $error) {
                        report($error);
                        $failed = true;
                        DB::table('automation_runs')->where('id',$id)->where('due_at','<=',now('UTC'))
                            ->update(['detail'=>'Processing delayed','due_at'=>now('UTC')->addMinutes(5)]);
                    }
                }
            } catch (\Throwable $error) {
                report($error);
                $failed = true;
            }
        }
        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
