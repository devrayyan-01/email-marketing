<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private const TABLES = ['sendportal_campaigns', 'sendportal_messages', 'sendportal_subscribers', 'outreach_events'];

    public function up(): void
    {
        Schema::create('workspace_activity', function (Blueprint $table) {
            $table->unsignedBigInteger('workspace_id')->primary();
            $table->bigInteger('revision')->default(0);
            $table->bigInteger('published')->default(0);
        });

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION workspace_activity_changed() RETURNS trigger LANGUAGE plpgsql AS $$
            DECLARE wid bigint;
            BEGIN
                wid := CASE WHEN TG_OP = 'DELETE' THEN OLD.workspace_id ELSE NEW.workspace_id END;
                INSERT INTO workspace_activity (workspace_id, revision) VALUES (wid, 1)
                  ON CONFLICT (workspace_id) DO UPDATE SET revision = workspace_activity.revision + 1;
                PERFORM pg_notify('workspace_activity_changed', wid::text);
                RETURN NULL;
            END $$;
            SQL);
        foreach (self::TABLES as $table) {
            DB::statement("CREATE TRIGGER notify_workspace_activity AFTER INSERT OR UPDATE OR DELETE ON {$table} FOR EACH ROW EXECUTE FUNCTION workspace_activity_changed()");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP FUNCTION workspace_activity_changed() CASCADE');
        }
        Schema::dropIfExists('workspace_activity');
    }
};
