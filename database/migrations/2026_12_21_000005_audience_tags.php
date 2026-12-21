<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach (['sendportal_subscribers','sendportal_tags'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->jsonb('labels')->default('[]'));
        }
        Schema::table('sendportal_campaigns', fn (Blueprint $t) => $t->jsonb('picked_leads')->nullable());
    }

    public function down(): void
    {
        Schema::table('sendportal_campaigns', fn (Blueprint $t) => $t->dropColumn('picked_leads'));
        foreach (['sendportal_subscribers','sendportal_tags'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn('labels'));
        }
    }
};
