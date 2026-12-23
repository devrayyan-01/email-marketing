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
                    ->where('version_paused',false)->where('lead_paused',false)->whereIn('status',['running','waiting','queued','paused'])->where('due_at','<=',now('UTC'))
                    ->orderBy('due_at')->orderBy('id')->limit(300)->pluck('id');
                foreach ($due as $id) {
                    try {
                        Engine::tick($id);
                    } catch (\Throwable $error) {
                        report($error);
                        $failed = true;
                        DB::table('automation_runs')->where('id',$id)->where('due_at','<=',now('UTC'))
                            ->update(['detail'=>'Processing delayed','due_at'=>now('UTC')->addMinutes(5)]);
                        if (!DB::table('automation_alerts')->where('run_id',$id)->where('body','Journey processing failed for a lead. Review the run history and application log.')
                            ->where('created_at','>=',now('UTC')->subHour())->exists()) {
                            DB::table('automation_alerts')->insert(['workspace_id'=>$flow->workspace_id,'run_id'=>$id,
                                'body'=>'Journey processing failed for a lead. Review the run history and application log.',
                                'created_at'=>now('UTC')]);
                        }
                        DB::table('automation_run_events')->insert(['automation_id'=>$flow->id,'run_id'=>$id,
                            'subscriber_id'=>DB::table('automation_runs')->where('id',$id)->value('subscriber_id'),
                            'step_type'=>'error','outcome'=>'failed','detail'=>'Processing delayed; see application log',
                            'created_at'=>now('UTC')]);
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
