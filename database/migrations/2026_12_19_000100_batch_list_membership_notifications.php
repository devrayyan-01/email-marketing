<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // A bulk list edit needs one refresh per affected workspace, not per lead.
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION workspace_list_changed() RETURNS trigger LANGUAGE plpgsql AS $$
            DECLARE wid bigint;
            BEGIN
                FOR wid IN
                    SELECT DISTINCT s.workspace_id
                    FROM changed_members c JOIN sendportal_subscribers s ON s.id = c.subscriber_id
                LOOP
                    PERFORM workspace_record_bump(wid);
                END LOOP;
                RETURN NULL;
            END $$;

            DROP TRIGGER notify_workspace_records ON sendportal_tag_subscriber;
            CREATE TRIGGER notify_workspace_records AFTER UPDATE ON sendportal_tag_subscriber
                FOR EACH ROW EXECUTE FUNCTION workspace_relation_changed('sendportal_subscribers', 'subscriber_id');
            CREATE TRIGGER notify_list_add AFTER INSERT ON sendportal_tag_subscriber
                REFERENCING NEW TABLE AS changed_members FOR EACH STATEMENT EXECUTE FUNCTION workspace_list_changed();
            CREATE TRIGGER notify_list_remove AFTER DELETE ON sendportal_tag_subscriber
                REFERENCING OLD TABLE AS changed_members FOR EACH STATEMENT EXECUTE FUNCTION workspace_list_changed();
            SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }
        DB::unprepared(<<<'SQL'
            DROP TRIGGER notify_list_remove ON sendportal_tag_subscriber;
            DROP TRIGGER notify_list_add ON sendportal_tag_subscriber;
            DROP TRIGGER notify_workspace_records ON sendportal_tag_subscriber;
            DROP FUNCTION workspace_list_changed();
            CREATE TRIGGER notify_workspace_records AFTER INSERT OR UPDATE OR DELETE ON sendportal_tag_subscriber
                FOR EACH ROW EXECUTE FUNCTION workspace_relation_changed('sendportal_subscribers', 'subscriber_id');
            SQL);
    }
};
