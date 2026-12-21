<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // Preserve historical records even if a workspace already has case variants.
        DB::statement('CREATE INDEX leads_workspace_lower_email ON sendportal_subscribers (workspace_id, lower(email))');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX leads_workspace_lower_email');
    }
};
