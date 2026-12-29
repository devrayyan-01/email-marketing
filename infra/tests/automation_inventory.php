<?php
// Exercise saved journeys and reusable templates without publishing or changing QA records.
declare(strict_types=1);

use App\Automation\Engine;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (config('app.url') !== 'https://localhost:19443' || config('delivery.external')) exit(2);

DB::beginTransaction();
try {
    DB::statement('SET TRANSACTION READ ONLY');
    $journeys = $templates = $failures = 0;
    foreach (DB::table('automations')->orderBy('id')->get() as $flow) {
        $kind = $flow->is_template ? 'template' : 'journey';
        $flow->is_template ? $templates++ : $journeys++;
        $member = DB::table('sendportal_subscribers as s')
            ->join('sendportal_tag_subscriber as link', 'link.subscriber_id', 's.id')
            ->join('sendportal_tags as t', 't.id', 'link.tag_id')
            ->where('s.workspace_id', $flow->workspace_id)->where('t.workspace_id', $flow->workspace_id)
            ->when(!$flow->is_template, fn ($q) => $q->where('t.id', $flow->list_id))
            ->whereNull('s.unsubscribed_at')
            ->whereRaw("(t.purpose='mixed' or (t.purpose='cold' and s.outreach_only) or (t.purpose='newsletter' and not s.outreach_only))")
            ->orderBy('t.id')->orderBy('s.id')->first(['s.*','t.id as sample_list']);
        if (!$member) {
            echo "No eligible sample for $kind #$flow->id\n";
            $failures++;
            continue;
        }
        // Templates have no list until the operator uses them to start a journey.
        if ($flow->is_template) $flow->list_id = $member->sample_list;
        try {
            Engine::validatePublish($flow);
            $steps = Engine::simulate($flow, $member);
            if (!$steps) throw new RuntimeException("Empty simulation for $kind #$flow->id");
            echo "PASS $kind #$flow->id lead #$member->id, ".count($steps)." simulated steps\n";
        } catch (ValidationException $exception) {
            echo "Invalid $kind #$flow->id: ".implode(', ', array_keys($exception->errors()))."\n";
            $failures++;
        }
    }
    echo "$journeys journeys, $templates templates, $failures failures\n";
} finally {
    DB::rollBack();
}
exit($failures || !$journeys ? 1 : 0);
