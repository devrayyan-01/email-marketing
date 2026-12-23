<?php

declare(strict_types=1);

namespace App\Automation;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class Engagement
{
    public const STARTS = [
        'listed'=>'Joins the list', 'tag_added'=>'Tag added', 'tag_removed'=>'Tag removed',
        'opened'=>'Email opened', 'clicked'=>'Link clicked', 'replied'=>'Personal reply received',
        'signup'=>'Signup confirmed', 'purchase'=>'Purchase recorded', 'visited'=>'Tracked signup page visited',
        'unsubscribed'=>'Unsubscribed', 'complaint'=>'Spam complaint received',
    ];

    public static function restrict(Builder $members, object $flow): void
    {
        $kind = $flow->start_event;
        if ($kind === 'listed') return;
        if (!$flow->published_at || !isset(self::STARTS[$kind])) {
            $members->whereRaw('false');
            return;
        }
        if ($kind === 'unsubscribed') {
            $members->where('s.unsubscribed_at','>=',$flow->published_at);
        } elseif (in_array($kind,['tag_added','tag_removed'],true)) {
            $members->whereIn('s.id',DB::table('journey_tag_changes')->where('workspace_id',$flow->workspace_id)
                ->where('tag',mb_strtolower($flow->start_tag))->where('event_type',$kind)
                ->where('occurred_at','>=',$flow->published_at)->select('subscriber_id'));
        } else {
            $members->whereExists(fn ($q) => $q->from('journey_signals as e')->where('e.workspace_id',$flow->workspace_id)
                ->whereColumn('e.subscriber_id','s.id')->whereRaw('lower(e.email)=lower(s.email)')
                ->where('e.kind',$kind)->whereBetween('e.at_time',[$flow->published_at,now('UTC')->addSecond()]));
        }
    }

    // Each signal type contributes once in the rolling window. Replays cannot inflate interest.
    public static function refresh(): void
    {
        DB::statement(<<<'SQL'
WITH recent AS (
    SELECT DISTINCT e.workspace_id,e.subscriber_id,e.kind FROM journey_signals e
    JOIN sendportal_subscribers s ON s.workspace_id=e.workspace_id AND s.id=e.subscriber_id AND lower(s.email)=lower(e.email)
    WHERE e.at_time BETWEEN ? AND ? AND s.unsubscribed_at IS NULL AND e.kind<>'complaint'
    AND NOT EXISTS (SELECT 1 FROM outreach_suppressions x WHERE x.workspace_id=s.workspace_id AND x.email=lower(s.email))
), points AS (
    SELECT workspace_id,subscriber_id,least(100,sum(case kind
        when 'opened' then 5 when 'clicked' then 15 when 'visited' then 10 when 'signup' then 20
        when 'replied' then 30 when 'purchase' then 50 else 0 end)) AS score
    FROM recent GROUP BY workspace_id,subscriber_id
), targets AS (
    SELECT workspace_id,subscriber_id,score FROM points
    UNION ALL
    SELECT c.workspace_id,c.subscriber_id,0 FROM conversation_crm c
    WHERE NOT c.manual_score AND c.score>0 AND NOT EXISTS
    (SELECT 1 FROM points p WHERE p.workspace_id=c.workspace_id AND p.subscriber_id=c.subscriber_id)
)
INSERT INTO conversation_crm(workspace_id,subscriber_id,score,created_at,updated_at)
SELECT workspace_id,subscriber_id,score,?,? FROM targets
ON CONFLICT (workspace_id,subscriber_id) DO UPDATE SET score=excluded.score,updated_at=excluded.updated_at
WHERE NOT conversation_crm.manual_score AND conversation_crm.score<>excluded.score
SQL, [now('UTC')->subDays(90),now('UTC')->addSecond(),now('UTC'),now('UTC')]);
    }
}
