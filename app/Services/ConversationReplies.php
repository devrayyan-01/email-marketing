<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;

final class ConversationReplies
{
    /** Call for a newly inserted authenticated reply, before generic reply enrollment handling. */
    public function ingested(int $workspace, string $email, ?string $subject, ?string $body): bool
    {
        $email = strtolower(trim($email));
        $contact = DB::table('sendportal_subscribers')->where('workspace_id', $workspace)
            ->whereRaw('lower(email) = ?', [$email])->orderBy('id')->first();
        if (!$contact) return false;

        $outOfOffice = preg_match('/\b(out of office|automatic reply|auto.?reply|away from (the )?office|on vacation)\b/i', ($subject ?? '')."\n".substr($body ?? '', 0, 500)) === 1;
        DB::table('conversation_crm')->insertOrIgnore([
            'workspace_id' => $workspace, 'subscriber_id' => $contact->id,
            'stage' => 'contacted', 'interest' => $outOfOffice ? 'follow_up' : 'unknown',
            'out_of_office' => $outOfOffice, 'follow_up_paused' => $outOfOffice,
            'score' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
        if ($outOfOffice) DB::table('conversation_crm')->where('workspace_id', $workspace)
            ->where('subscriber_id', $contact->id)->update([
                'out_of_office' => true, 'follow_up_paused' => true, 'updated_at' => now(),
            ]);
        if (!$outOfOffice) return false;

        DB::table('outreach_enrollments')->where('workspace_id', $workspace)
            ->where('subscriber_id', $contact->id)->where('status', 'active')
            ->update(['status' => 'paused', 'updated_at' => now()]);
        $owner = DB::table('conversation_crm')->where('workspace_id', $workspace)
            ->where('subscriber_id', $contact->id)->value('assignee_id');
        if ($owner) {
            DB::table('conversation_items')->insert(['workspace_id' => $workspace, 'subscriber_id' => $contact->id,
                'author_id' => $owner, 'kind' => 'alert',
                'body' => 'Out-of-office reply detected. Follow-up paused for the assigned teammate to review.',
                'created_at' => now(), 'updated_at' => now()]);
        }
        return true;
    }

    public function release(int $workspace, int $lead): void
    {
        // A queued job can be consumed while the lead is away. Restore only unsent jobs.
        $paused = DB::table('outreach_enrollments')->where('workspace_id',$workspace)
            ->where('subscriber_id',$lead)->where('status','paused');
        $legacy = DB::table('outreach_sequence_messages as m')->join('sendportal_messages as s','s.id','m.message_id')
            ->whereIn('m.enrollment_id',(clone $paused)->select('id'))->whereNull('s.sent_at')
            ->where('s.workspace_id',$workspace)->where('s.subscriber_id',$lead)->pluck('s.id');
        $paused->update(['status'=>'active','updated_at'=>now('UTC')]);
        $runs = DB::table('automation_runs')->where('subscriber_id',$lead)
            ->whereIn('automation_id',DB::table('automations')->where('workspace_id',$workspace)->select('id'))
            ->whereIn('status',['paused','queued']);
        $pending = (clone $runs)->whereNotNull('pending_message')->pluck('pending_message');
        (clone $runs)->where('status','paused')->whereNull('pending_message')
            ->update(['status'=>'running','due_at'=>now('UTC')]);
        $runs->whereNotNull('pending_message')->update(['status'=>'queued','due_at'=>now('UTC')]);
        foreach ($legacy->merge($pending)->unique() as $id) {
            DB::table('outreach_deferred_messages')->insertOrIgnore(['message_id'=>$id,'reason'=>'resumed',
                'retry_at'=>now('UTC'),'created_at'=>now('UTC'),'updated_at'=>now('UTC')]);
        }
    }
}
