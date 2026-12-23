<?php
use Illuminate\Support\Facades\DB;
use App\Services\MarketingInsights;
use Carbon\CarbonImmutable;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (config('app.url') !== 'https://localhost:19443' || config('delivery.external')) exit(2);
function verifyInsight($ok,$name) { if (!$ok) throw new LogicException($name); echo "PASS $name\n"; }
DB::beginTransaction();
try {
    $report = new MarketingInsights();
    $m = DB::table('sendportal_messages')->where('workspace_id',1)->whereNotNull('sent_at')->where('source_type',Sendportal\Base\Models\Campaign::class)->first();
    $day = CarbonImmutable::parse($m->sent_at,'UTC')->startOfDay();
    $range = [$day,$day->addDay()];
    $before = $report->summary(1,...$range);
    $event = DB::table('outreach_events')->insertGetId(['workspace_id'=>1,'provider'=>'fixture','external_event_id'=>(string) Illuminate\Support\Str::uuid(),'message_id'=>$m->id,'event_type'=>'conversion','occurred_at'=>$m->sent_at]);
    DB::table('marketing_amounts')->insert(['workspace_id'=>1,'kind'=>'conversion','record_id'=>$event,'amount'=>120,'updated_at'=>now()]);
    DB::table('marketing_amounts')->insert(['workspace_id'=>1,'kind'=>'cost','record_id'=>$m->source_id,'amount'=>40,'updated_at'=>now()]);
    $after = $report->summary(1,...$range);
    verifyInsight($after['purchases']===$before['purchases']+1 && $after['signups']===$before['signups'],'separate signup and conversion counts');
    verifyInsight($after['revenue']-$before['revenue']==120,'event-linked revenue');
    verifyInsight($report->summary(999999,...$range)['sent']===0,'workspace isolation');
    verifyInsight(MarketingInsights::roi(120,40)==200 && MarketingInsights::roi(120,0)===null,'ROI and zero cost');
    $report->generate(1,$day);
    $report->generate(1,$day);
    verifyInsight(DB::table('marketing_reports')->where('workspace_id',1)->whereIn('cadence',['weekly','monthly'])->count()>=2,'scheduled reports');
} finally {DB::rollBack();}
