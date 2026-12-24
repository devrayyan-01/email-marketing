<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('automations', function (Blueprint $table) {
            $table->string('start_event', 24)->default('listed');
            $table->string('start_tag', 100)->nullable();
        });
        Schema::table('conversation_crm', fn (Blueprint $table) => $table->boolean('manual_score')->default(false));
        DB::table('conversation_crm')->where('score','>',0)->update(['manual_score'=>true]);
        DB::statement('CREATE INDEX automation_due_runs ON automation_runs (automation_id,due_at,id) WHERE NOT version_paused');
        // Record actual changes, including bulk imports and rapid add/remove pairs between scheduler ticks.
        DB::unprepared(<<<'SQL'
CREATE TABLE journey_tag_changes (
    workspace_id bigint NOT NULL, subscriber_id bigint NOT NULL REFERENCES sendportal_subscribers(id) ON DELETE CASCADE,
    tag text NOT NULL, event_type text NOT NULL, occurred_at timestamp NOT NULL,
    PRIMARY KEY (workspace_id, subscriber_id, tag, event_type)
);
CREATE INDEX journey_tag_time ON journey_tag_changes (workspace_id,tag,event_type,occurred_at);
CREATE OR REPLACE FUNCTION capture_journey_tags() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE previous jsonb := '[]';
BEGIN
    IF TG_OP='UPDATE' THEN previous := OLD.labels; END IF;
    IF previous IS NOT DISTINCT FROM NEW.labels THEN RETURN NEW; END IF;
    INSERT INTO journey_tag_changes
    SELECT NEW.workspace_id,NEW.id,coalesce(a.tag,b.tag),
        CASE WHEN a.tag IS NULL THEN 'tag_added' ELSE 'tag_removed' END, clock_timestamp() AT TIME ZONE 'UTC'
    FROM (SELECT DISTINCT lower(value) AS tag FROM jsonb_array_elements_text(previous)) a
    FULL JOIN (SELECT DISTINCT lower(value) AS tag FROM jsonb_array_elements_text(NEW.labels)) b USING (tag)
    WHERE (a.tag IS NULL OR b.tag IS NULL) AND coalesce(a.tag,b.tag) IS NOT NULL
    ON CONFLICT (workspace_id,subscriber_id,tag,event_type) DO UPDATE SET occurred_at=excluded.occurred_at;
    RETURN NEW;
END $$;
CREATE TRIGGER capture_journey_tags AFTER INSERT OR UPDATE OF labels ON sendportal_subscribers
    FOR EACH ROW EXECUTE FUNCTION capture_journey_tags();

CREATE VIEW journey_signals AS
SELECT m.workspace_id,m.subscriber_id,m.recipient_email AS email, sig.kind, sig.at_time
FROM sendportal_messages m
CROSS JOIN LATERAL (VALUES ('opened',m.opened_at),('clicked',m.clicked_at)) sig(kind,at_time)
WHERE sig.at_time IS NOT NULL
UNION ALL
SELECT m.workspace_id,m.subscriber_id,m.recipient_email,case when e.event_type='conversion' then 'purchase' else 'complaint' end,e.occurred_at
FROM outreach_events e JOIN sendportal_messages m ON e.workspace_id=m.workspace_id AND e.message_id=m.id
WHERE e.event_type IN ('conversion','complaint')
UNION ALL
SELECT m.workspace_id,m.subscriber_id,m.recipient_email,'visited',v.visited_at
FROM automation_visits v JOIN sendportal_messages m ON m.id=v.message_id
UNION ALL
SELECT workspace_id,subscriber_id,email,'signup',confirmed_at FROM audience_consents WHERE status='confirmed'
UNION ALL
SELECT s.workspace_id,s.id,s.email,'replied',r.last_replied_at FROM outreach_replies r
JOIN sendportal_subscribers s ON s.workspace_id=r.workspace_id AND lower(s.email)=r.email;
SQL);
    }

    public function down(): void
    {
        DB::statement("UPDATE automations SET active=false WHERE start_event <> 'listed'");
        DB::unprepared('DROP VIEW journey_signals; DROP TRIGGER capture_journey_tags ON sendportal_subscribers;
            DROP FUNCTION capture_journey_tags(); DROP INDEX automation_due_runs; DROP TABLE journey_tag_changes;');
        Schema::table('conversation_crm', fn (Blueprint $table) => $table->dropColumn('manual_score'));
        Schema::table('automations', fn (Blueprint $table) => $table->dropColumn(['start_event','start_tag']));
    }
};
