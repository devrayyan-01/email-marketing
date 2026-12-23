<?php

declare(strict_types=1);

namespace App\Mail;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class DeliverabilityMonitor
{
    public function inspectAll(CarbonImmutable $now): int
    {
        $checked = 0;
        DB::table('mailbox_connections')->orderBy('id')->chunkById(100, function ($mailboxes) use ($now, &$checked): void {
            foreach ($mailboxes as $mailbox) {
                DB::transaction(function () use ($mailbox, $now): void {
                    app(MailboxSafety::class)->check((int) $mailbox->workspace_id,
                        (int) $mailbox->email_service_id, $mailbox->address, $now);
                });
                $checked++;
            }
        });
        return $checked;
    }

    public function trends(int $workspace, CarbonImmutable $now): array
    {
        $rows = DB::table('sendportal_messages as m')
            ->leftJoin('outreach_events as e',function ($join) {
                $join->on('e.workspace_id','m.workspace_id')->on('e.message_id','m.id')
                    ->whereIn('e.event_type',['bounce','complaint']);
            })
            ->where('m.workspace_id',$workspace)->whereBetween('m.sent_at',[$now->subDays(14),$now])
            ->where('m.from_email','like','%@%')
            ->selectRaw("lower(split_part(m.from_email,'@',2)) as domain,
                case when m.sent_at >= ? then 'current' else 'previous' end as period,
                count(distinct m.id) as sent,
                count(distinct m.id) filter (where e.event_type='bounce' and e.bounce_class is distinct from 'temporary') as bounces,
                count(distinct m.id) filter (where e.event_type='bounce' and e.bounce_class='temporary') as temporary,
                count(distinct m.id) filter (where e.event_type='complaint') as complaints",[$now->subDays(7)])
            ->groupByRaw('1,2')->orderBy('domain')->get();
        $counts = [];
        foreach ($rows as $row) $counts[$row->domain][$row->period] = (array)$row;
        return $counts;
    }
}
