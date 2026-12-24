<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private const DIRECT_TABLES = [
        'api_tokens',
        'audience_segments', 'audience_welcome_deliveries', 'audience_welcome_steps',
        'campaign_design_versions', 'campaign_editor_assets', 'campaign_review_requests',
        'invitations', 'workspace_users',
        'outreach_campaign_senders', 'outreach_enrollments', 'outreach_replies',
        'outreach_senders', 'outreach_sequences', 'outreach_suppressions',
        'sendportal_email_services', 'sendportal_tags', 'sendportal_templates',
    ];

    // These records inherit their workspace from a parent row rather than storing it.
    private const RELATED_TABLES = [
        'outreach_deferred_messages' => ['sendportal_messages', 'message_id'],
        'outreach_sequence_messages' => ['outreach_enrollments', 'enrollment_id'],
        'outreach_sequence_steps' => ['outreach_sequences', 'sequence_id'],
        'sendportal_campaign_tag' => ['sendportal_campaigns', 'campaign_id'],
        'sendportal_message_failures' => ['sendportal_messages', 'message_id'],
        'sendportal_tag_subscriber' => ['sendportal_subscribers', 'subscriber_id'],
    ];

    public function up(): void
    {
        Schema::create('workspace_member_revocations', function (Blueprint $table): void {
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['workspace_id', 'user_id']);
        });

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION workspace_record_bump(wid bigint) RETURNS void LANGUAGE plpgsql AS $$
            BEGIN
                IF wid IS NULL THEN RETURN; END IF;
                INSERT INTO workspace_activity (workspace_id, revision) VALUES (wid, 1)
                  ON CONFLICT (workspace_id) DO UPDATE SET revision = workspace_activity.revision + 1;
                PERFORM pg_notify('workspace_activity_changed', wid::text);
            END $$;

            CREATE OR REPLACE FUNCTION workspace_record_changed() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                IF TG_OP = 'UPDATE' THEN
                    IF OLD IS NOT DISTINCT FROM NEW THEN RETURN NULL; END IF;
                    IF OLD.workspace_id IS DISTINCT FROM NEW.workspace_id THEN
                        PERFORM workspace_record_bump(OLD.workspace_id);
                    END IF;
                END IF;
                PERFORM workspace_record_bump(CASE WHEN TG_OP = 'DELETE' THEN OLD.workspace_id ELSE NEW.workspace_id END);
                RETURN NULL;
            END $$;

            CREATE OR REPLACE FUNCTION workspace_relation_changed() RETURNS trigger LANGUAGE plpgsql AS $$
            DECLARE old_workspace bigint; new_workspace bigint; foreign_id bigint;
            BEGIN
                IF TG_OP = 'UPDATE' THEN
                    IF OLD IS NOT DISTINCT FROM NEW THEN RETURN NULL; END IF;
                END IF;
                IF TG_OP <> 'INSERT' THEN
                    foreign_id := (to_jsonb(OLD)->>TG_ARGV[1])::bigint;
                    EXECUTE format('SELECT workspace_id FROM %I WHERE id = $1', TG_ARGV[0])
                        INTO old_workspace USING foreign_id;
                END IF;
                IF TG_OP <> 'DELETE' THEN
                    foreign_id := (to_jsonb(NEW)->>TG_ARGV[1])::bigint;
                    EXECUTE format('SELECT workspace_id FROM %I WHERE id = $1', TG_ARGV[0])
                        INTO new_workspace USING foreign_id;
                END IF;
                PERFORM workspace_record_bump(old_workspace);
                IF new_workspace IS DISTINCT FROM old_workspace THEN
                    PERFORM workspace_record_bump(new_workspace);
                END IF;
                RETURN NULL;
            END $$;

            CREATE OR REPLACE FUNCTION workspace_profile_changed() RETURNS trigger LANGUAGE plpgsql AS $$
            DECLARE wid bigint;
            BEGIN
                IF OLD.name IS NOT DISTINCT FROM NEW.name
                    AND OLD.email IS NOT DISTINCT FROM NEW.email
                    AND OLD.email_verified_at IS NOT DISTINCT FROM NEW.email_verified_at
                    AND OLD.locale IS NOT DISTINCT FROM NEW.locale THEN RETURN NULL; END IF;
                FOR wid IN SELECT workspace_id FROM workspace_users WHERE user_id = NEW.id LOOP
                    PERFORM workspace_record_bump(wid);
                END LOOP;
                RETURN NULL;
            END $$;

            CREATE OR REPLACE FUNCTION workspace_settings_changed() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                IF OLD.name IS DISTINCT FROM NEW.name
                    OR OLD.campaign_review_required IS DISTINCT FROM NEW.campaign_review_required THEN
                    PERFORM workspace_record_bump(NEW.id);
                END IF;
                RETURN NULL;
            END $$;

            -- Outreach shows the shared daily sending quota to every workspace.
            CREATE OR REPLACE FUNCTION workspace_daily_usage_changed() RETURNS trigger LANGUAGE plpgsql AS $$
            DECLARE wid bigint; today_utc date := (CURRENT_TIMESTAMP AT TIME ZONE 'UTC')::date;
            BEGIN
                IF TG_OP = 'INSERT' THEN
                    IF NEW.usage_date <> today_utc THEN RETURN NULL; END IF;
                ELSIF TG_OP = 'DELETE' THEN
                    IF OLD.usage_date <> today_utc THEN RETURN NULL; END IF;
                ELSE
                    IF OLD IS NOT DISTINCT FROM NEW THEN RETURN NULL; END IF;
                    IF OLD.usage_date <> today_utc AND NEW.usage_date <> today_utc THEN RETURN NULL; END IF;
                END IF;
                FOR wid IN SELECT id FROM workspaces LOOP
                    PERFORM workspace_record_bump(wid);
                END LOOP;
                RETURN NULL;
            END $$;

            CREATE OR REPLACE FUNCTION workspace_membership_revocation_changed() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                IF TG_OP = 'DELETE' THEN
                    INSERT INTO workspace_member_revocations (workspace_id, user_id)
                        VALUES (OLD.workspace_id, OLD.user_id)
                        ON CONFLICT (workspace_id, user_id) DO NOTHING;
                ELSE
                    DELETE FROM workspace_member_revocations
                        WHERE workspace_id = NEW.workspace_id AND user_id = NEW.user_id;
                END IF;
                RETURN NULL;
            END $$;
            SQL);

        foreach (self::DIRECT_TABLES as $table) {
            DB::statement("CREATE TRIGGER notify_workspace_records AFTER INSERT OR UPDATE OR DELETE ON {$table} FOR EACH ROW EXECUTE FUNCTION workspace_record_changed()");
        }
        foreach (self::RELATED_TABLES as $table => [$parent, $key]) {
            DB::statement("CREATE TRIGGER notify_workspace_records AFTER INSERT OR UPDATE OR DELETE ON {$table} FOR EACH ROW EXECUTE FUNCTION workspace_relation_changed('{$parent}', '{$key}')");
        }
        DB::statement('CREATE TRIGGER notify_workspace_profile AFTER UPDATE OF name, email, email_verified_at, locale ON users FOR EACH ROW EXECUTE FUNCTION workspace_profile_changed()');
        DB::statement('CREATE TRIGGER notify_workspace_settings AFTER UPDATE OF name, campaign_review_required ON workspaces FOR EACH ROW EXECUTE FUNCTION workspace_settings_changed()');
        DB::statement('CREATE TRIGGER notify_workspace_daily_usage AFTER INSERT OR UPDATE OR DELETE ON outreach_daily_usage FOR EACH ROW EXECUTE FUNCTION workspace_daily_usage_changed()');
        DB::statement('CREATE TRIGGER notify_workspace_revocations AFTER INSERT OR DELETE ON workspace_users FOR EACH ROW EXECUTE FUNCTION workspace_membership_revocation_changed()');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            foreach (self::DIRECT_TABLES as $table) {
                DB::statement("DROP TRIGGER IF EXISTS notify_workspace_records ON {$table}");
            }
            foreach (array_keys(self::RELATED_TABLES) as $table) {
                DB::statement("DROP TRIGGER IF EXISTS notify_workspace_records ON {$table}");
            }
            DB::statement('DROP TRIGGER IF EXISTS notify_workspace_profile ON users');
            DB::statement('DROP TRIGGER IF EXISTS notify_workspace_settings ON workspaces');
            DB::statement('DROP TRIGGER IF EXISTS notify_workspace_daily_usage ON outreach_daily_usage');
            DB::statement('DROP TRIGGER IF EXISTS notify_workspace_revocations ON workspace_users');
            foreach (['workspace_membership_revocation_changed', 'workspace_daily_usage_changed', 'workspace_settings_changed',
                'workspace_profile_changed', 'workspace_relation_changed', 'workspace_record_changed'] as $function) {
                DB::statement("DROP FUNCTION IF EXISTS {$function}()");
            }
            DB::statement('DROP FUNCTION IF EXISTS workspace_record_bump(bigint)');
        }
        Schema::dropIfExists('workspace_member_revocations');
    }
};
