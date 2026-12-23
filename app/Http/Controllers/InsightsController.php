<?php

namespace App\Http\Controllers;

use App\Services\MarketingInsights;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class InsightsController
{
    public const PAGES = [
        'funnel'=>'Marketing funnel', 'comparison'=>'Campaign performance', 'revenue'=>'Revenue attribution',
        'heatmap'=>'Engagement by send time', 'audience'=>'Growth and retention',
        'mailboxes'=>'Mailbox performance', 'journeys'=>'Journey performance','saved'=>'Saved reports',
    ];

    private function range(Request $request): array
    {
        $data = $request->validate(['from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d']);
        $end = CarbonImmutable::parse($data['to'] ?? 'today','UTC')->startOfDay();
        $start = isset($data['from']) ? CarbonImmutable::parse($data['from'],'UTC') : $end->subDays(29);
        if ($start->gt($end)) throw \Illuminate\Validation\ValidationException::withMessages(['from'=>'Choose a start date on or before the end date.']);
        return [$start,$end->addDay()];
    }

    public function show(Request $request, MarketingInsights $reports, string $section)
    {
        $w = $request->user()->currentWorkspaceId();
        abort_unless($request->user()->workspaces()->whereKey($w)->exists(),403);
        $owner = $request->user()->ownsCurrentWorkspace();
        abort_if(!$owner && in_array($section,['revenue','saved']),403);
        [$from,$until] = $this->range($request);
        $title = self::PAGES[$section];
        $mail = $reports->messages($w,$from,$until);
        $items = $summary = $heat = $best = null;
        if ($section === 'funnel') {
            $summary = $reports->summary($w,$from,$until);
        } elseif ($section === 'comparison') {
            $items = $reports->campaigns($w,$from,$until)->paginate(100)->withQueryString();
        } elseif ($section === 'revenue') {
            $items = $mail->join('outreach_events as e','e.message_id','m.id')->where('e.workspace_id',$w)
                ->where('e.event_type','conversion')->leftJoin('marketing_amounts as a',fn($j)=>$j->on('a.record_id','e.id')
                    ->on('a.workspace_id','e.workspace_id')->where('a.kind','conversion'))
                ->orderByDesc('e.occurred_at')->orderByDesc('e.id')
                ->paginate(100,['m.recipient_email','m.subject','e.id','e.occurred_at','a.amount'])->withQueryString();
        } elseif ($section === 'heatmap') {
            $heat = $mail->selectRaw('extract(isodow from sent_at)::int as weekday,extract(hour from sent_at)::int as hour,
                count(*) as sent,count(clicked_at) as clicks,count(opened_at) as opens')->groupByRaw('1,2')
                ->get()->keyBy(fn($row)=>$row->weekday.'-'.$row->hour);
            $best = $heat->filter(fn($r)=>$r->sent>=10 && $r->clicks>0)->sortByDesc(fn($r)=>$r->clicks/$r->sent)->first();
        } elseif ($section === 'audience') {
            $items = DB::table('sendportal_subscribers')->where('workspace_id',$w)
                ->where('created_at','>=',$from)->where('created_at','<',$until)->where('outreach_only',false)
                ->selectRaw("to_char(created_at,'YYYY-MM') as cohort,count(*) as added,
                    count(*) filter(where unsubscribed_at is null) as retained,count(unsubscribed_at) as lost")
                ->groupByRaw('1')->orderByDesc('cohort')->paginate(100)->withQueryString();
        } elseif ($section === 'mailboxes') {
            $domain = $request->query('group')==='domain';
            $field = $domain ? "lower(split_part(from_email,'@',2))" : 'lower(from_email)';
            $items = $mail->selectRaw("$field as sender,count(*) as sent,count(delivered_at) as delivered,
                count(clicked_at) as clicked,count(bounced_at) as bounced,count(complained_at) as complaints")
                ->groupByRaw($field)->orderByDesc('sent')->orderBy('sender')->paginate(100)->withQueryString();
        } elseif ($section === 'journeys') {
            $goals = DB::table('automation_run_events')->where('step_type','goal')->select('run_id')->distinct();
            $items = DB::table('automations as a')->join('automation_runs as r','r.automation_id','a.id')->where('r.status','!=','excluded')
                ->leftJoinSub($goals,'g','g.run_id','r.id')->where('a.workspace_id',$w)
                ->where('r.created_at','>=',$from)->where('r.created_at','<',$until)
                ->selectRaw("a.name,a.id,count(*) as entered,count(g.run_id) as goals,
                    count(*) filter(where r.status='complete') as finished,count(*) filter(where r.status='stopped') as stopped")
                ->groupBy('a.id','a.name')->orderByDesc('entered')->orderBy('a.id')->paginate(100)->withQueryString();
        } else {
            $items = DB::table('marketing_reports')->where('workspace_id',$w)->orderByDesc('id')->paginate(100);
        }
        return view('insights.show',compact('owner','title','section','from','until','summary','items','heat','best'));
    }

    public function save(Request $request, MarketingInsights $reports)
    {
        $data = $request->validate(['name'=>'required|string|max:100']);
        $reports->save($request->user()->currentWorkspaceId(),...array_merge($this->range($request),[$data['name']]));
        return redirect()->route('activity.insights.saved')->with('success','Report saved.');
    }

    public function amount(Request $request,string $kind,int $id)
    {
        $workspace = $request->user()->currentWorkspaceId();
        $amount = $request->validate(['amount'=>'required|numeric|decimal:0,2|min:0|max:999999999999.99'])['amount'];
        $query = $kind==='cost' ? DB::table('sendportal_campaigns') : DB::table('outreach_events')->where('event_type','conversion');
        abort_unless($query->where('workspace_id',$workspace)->where('id',$id)->exists(),404);
        DB::table('marketing_amounts')->upsert([['kind'=>$kind,'workspace_id'=>$workspace,'record_id'=>$id,
            'amount'=>$amount,'updated_at'=>now('UTC')]],['workspace_id','kind','record_id'],['amount','updated_at']);
        return back()->with('success','Amount saved.');
    }
}
