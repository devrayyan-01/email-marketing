<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('outreach_events', function (Blueprint $table): void {
            $table->string('provider_reference', 255)->nullable();
            $table->index(['workspace_id','provider_reference'], 'delivery_alias');
        });
    }

    public function down(): void
    {
        Schema::table('outreach_events', function (Blueprint $table): void {
            $table->dropIndex('delivery_alias');
            $table->dropColumn('provider_reference');
        });
    }
};
