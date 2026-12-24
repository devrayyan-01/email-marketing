<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('campaign_folders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->string('name', 120);
            $table->timestamps();
            $table->unique(['workspace_id', 'name']);
        });
        Schema::table('sendportal_campaigns', function (Blueprint $table) {
            $table->unsignedBigInteger('folder_id')->nullable()->index();
            $table->timestamp('archived_at')->nullable()->index();
        });
        Schema::create('campaign_team_notes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedBigInteger('campaign_id');
            $table->unsignedBigInteger('user_id');
            $table->text('body');
            $table->timestamps();
            $table->index(['workspace_id', 'campaign_id', 'id']);
        });
        Schema::create('campaign_snapshots', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedBigInteger('campaign_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->jsonb('payload');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['workspace_id', 'campaign_id', 'id']);
        });
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION snapshot_campaign_draft_change() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF OLD.status_id = 1 AND NEW.status_id = 1 AND (
        OLD.name IS DISTINCT FROM NEW.name OR OLD.subject IS DISTINCT FROM NEW.subject OR
        OLD.content IS DISTINCT FROM NEW.content OR OLD.from_name IS DISTINCT FROM NEW.from_name OR
        OLD.from_email IS DISTINCT FROM NEW.from_email OR OLD.email_service_id IS DISTINCT FROM NEW.email_service_id OR
        OLD.send_to_all IS DISTINCT FROM NEW.send_to_all OR OLD.picked_leads IS DISTINCT FROM NEW.picked_leads
    ) THEN
        INSERT INTO campaign_snapshots (workspace_id, campaign_id, user_id, payload, created_at)
        VALUES (OLD.workspace_id, OLD.id, NULL,
            jsonb_build_object('name', OLD.name, 'subject', OLD.subject, 'content', OLD.content,
                'from_name', OLD.from_name, 'from_email', OLD.from_email,
                'email_service_id', OLD.email_service_id, 'send_to_all', OLD.send_to_all,
                'picked_leads', OLD.picked_leads), now());
    END IF;
    RETURN NEW;
END $$;
CREATE TRIGGER campaign_draft_snapshot BEFORE UPDATE ON sendportal_campaigns
FOR EACH ROW EXECUTE FUNCTION snapshot_campaign_draft_change();
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS campaign_draft_snapshot ON sendportal_campaigns; DROP FUNCTION IF EXISTS snapshot_campaign_draft_change()');
        Schema::dropIfExists('campaign_snapshots');
        Schema::dropIfExists('campaign_team_notes');
        Schema::table('sendportal_campaigns', fn (Blueprint $table) => $table->dropColumn(['folder_id', 'archived_at']));
        Schema::dropIfExists('campaign_folders');
    }
};
