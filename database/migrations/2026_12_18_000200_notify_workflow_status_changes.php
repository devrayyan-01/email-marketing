<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE TRIGGER notify_workspace_records AFTER INSERT OR UPDATE OR DELETE
                ON workflow_statuses FOR EACH ROW EXECUTE FUNCTION workspace_record_changed()');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP TRIGGER IF EXISTS notify_workspace_records ON workflow_statuses');
        }
    }
};
