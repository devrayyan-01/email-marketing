<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class WorkspaceActivity
{
    public const LABELS = [
        'contacts' => 'Contacts', 'campaigns' => 'Campaigns',
        'queued' => 'Queued campaigns', 'sending' => 'Campaigns sending',
        'submitted' => 'Submitted to transport', 'delivered' => 'Reported delivered',
        'replies' => 'Replies received', 'bounces' => 'Bounced',
        'complaints' => 'Complaints', 'optouts' => 'Unsubscribed contacts',
    ];

    public function snapshot(int $workspace): array
    {
        // One statement gives the version and its counters the same PostgreSQL snapshot.
        $row = DB::selectOne(<<<'SQL'
            WITH workspace AS (SELECT CAST(? AS bigint) AS id)
            SELECT coalesce((SELECT revision FROM workspace_activity WHERE workspace_id = w.id), 0) AS revision,
                c.campaigns, c.queued, c.sending,
                (SELECT count(*) FROM outreach_events WHERE workspace_id = w.id AND event_type = 'reply') AS replies,
                s.contacts, s.optouts, m.messages, m.submitted, m.delivered, m.bounces, m.complaints
            FROM workspace w CROSS JOIN LATERAL (
                SELECT count(*) AS campaigns, count(*) FILTER (WHERE status_id = 2) AS queued,
                    count(*) FILTER (WHERE status_id = 3) AS sending
                FROM sendportal_campaigns WHERE workspace_id = w.id
            ) c CROSS JOIN LATERAL (
                SELECT count(*) AS contacts, count(unsubscribed_at) AS optouts
                FROM sendportal_subscribers WHERE workspace_id = w.id
            ) s CROSS JOIN LATERAL (
                SELECT count(*) AS messages, count(sent_at) AS submitted, count(delivered_at) AS delivered,
                    count(bounced_at) AS bounces, count(complained_at) AS complaints
                FROM sendportal_messages WHERE workspace_id = w.id
            ) m
            SQL, [$workspace]);

        return array_map('intval', (array) $row);
    }
}
