<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Sendportal\Base\Models\Campaign;

final class MarketingInsights
{
    // All engagement attributed to messages sent in the selected UTC window.
    public function messages(int $workspace, CarbonImmutable $from, CarbonImmutable $until)
    {
        return DB::table('sendportal_messages as m')->where('m.workspace_id',$workspace)
            ->where('m.sent_at','>=',$from)->where('m.sent_at','<',$until);
    }

    public function summary(int $workspace, CarbonImmutable $from, CarbonImmutable $until): array
    {
        $mail = $this->messages($workspace,$from,$until);
        $counts = (array)(clone $mail)->selectRaw('count(*) as sent, count(m.delivered_at) as delivered,
            count(m.opened_at) as opened, count(m.clicked_at) as clicked, count(m.bounced_at) as bounced,
            count(m.complained_at) as complaints, count(m.unsubscribed_at) as unsubscribed')->first();
        $counts['signups'] = (clone $mail)->join('audience_consents as a','a.source_message_id','m.id')
            ->where('a.workspace_id',$workspace)->whereColumn('a.subscriber_id','m.subscriber_id')
            ->where('a.status','confirmed')->count();
        $events = (clone $mail)->join('outreach_events as e','e.message_id','m.id')->where('e.workspace_id',$workspace);
        $counts['replies'] = (clone $events)->where('e.event_type','reply')->count();
        $purchases = $events->where('e.event_type','conversion')->leftJoin('marketing_amounts as a',function ($join) {
            $join->on('a.record_id','e.id')->on('a.workspace_id','e.workspace_id')->where('a.kind','conversion');
        })->selectRaw('count(*) as purchases, count(a.amount) as valued, coalesce(sum(a.amount),0) as revenue')->first();
        return $counts + (array)$purchases;
    }

    public static function roi(float $revenue, float $cost): ?float
    {
        return $cost > 0 ? round(($revenue-$cost)/$cost*100,2) : null;
    }

    public function campaigns(int $workspace, CarbonImmutable $from, CarbonImmutable $until)
    {
        $purchases = DB::table('outreach_events as e')->where('e.workspace_id',$workspace)
            ->where('e.event_type','conversion')->leftJoin('marketing_amounts as a',function ($join) {
                $join->on('a.record_id','e.id')->on('a.workspace_id','e.workspace_id')->where('a.kind','conversion');
            })->groupBy('e.message_id')->selectRaw('e.message_id,count(*) as purchases,count(a.amount) as valued,sum(a.amount) as revenue');
        return $this->messages($workspace,$from,$until)->where('m.source_type',Campaign::class)
            ->join('sendportal_campaigns as c','c.id','m.source_id')->where('c.workspace_id',$workspace)
            ->leftJoinSub($purchases,'p','p.message_id','m.id')
            ->leftJoin('marketing_amounts as cost',fn($join)=>$join->on('cost.record_id','c.id')
                ->on('cost.workspace_id','c.workspace_id')->where('cost.kind','cost'))
            ->groupBy('c.id','c.name','cost.amount')->orderByDesc('sent')->orderByDesc('c.id')
            ->selectRaw('c.id,c.name,cost.amount as cost,count(*) as sent,count(m.delivered_at) as delivered,
                count(m.opened_at) as opened,count(m.clicked_at) as clicked,coalesce(sum(p.purchases),0) as purchases,
                coalesce(sum(p.valued),0) as valued,coalesce(sum(p.revenue),0) as revenue');
    }

    public function save(int $workspace, CarbonImmutable $from, CarbonImmutable $until, string $name, ?string $cadence=null): void
    {
        DB::table('marketing_reports')->insertOrIgnore([
            'workspace_id'=>$workspace,'name'=>$name,'starts'=>$from->toDateString(),
            'ends'=>$until->subDay()->toDateString(),'cadence'=>$cadence,
            'summary'=>json_encode($this->summary($workspace,$from,$until),JSON_THROW_ON_ERROR),
            'created_at'=>now('UTC')
        ]);
    }

    public function generate(int $workspace, CarbonImmutable $now): void
    {
        foreach (['weekly'=>$now->startOfWeek(1),'monthly'=>$now->startOfMonth()] as $cadence=>$until) {
            $from = $cadence==='weekly' ? $until->subWeek() : $until->subMonth();
            if (!DB::table('marketing_reports')->where('workspace_id',$workspace)
                ->where('cadence',$cadence)->where('starts',$from->toDateString())->exists()) {
                $this->save($workspace,$from,$until,ucfirst($cadence).' performance',$cadence);
            }
        }
    }
}
