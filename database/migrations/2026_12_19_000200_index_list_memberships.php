<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public $withinTransaction = false;

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') return;

        DB::statement('CREATE INDEX CONCURRENTLY IF NOT EXISTS membership_by_list ON sendportal_tag_subscriber (tag_id, subscriber_id)');
        DB::statement('CREATE INDEX CONCURRENTLY IF NOT EXISTS membership_by_lead ON sendportal_tag_subscriber (subscriber_id, tag_id)');
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') return;

        DB::statement('DROP INDEX CONCURRENTLY IF EXISTS membership_by_lead');
        DB::statement('DROP INDEX CONCURRENTLY IF EXISTS membership_by_list');
    }
};
