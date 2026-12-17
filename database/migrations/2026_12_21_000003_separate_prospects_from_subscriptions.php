<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('sendportal_tags', function (Blueprint $table) {
            $table->string('purpose', 16)->default('mixed');
        });
        Schema::table('sendportal_subscribers', function (Blueprint $table) {
            $table->boolean('outreach_only')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('sendportal_tags', fn (Blueprint $table) => $table->dropColumn('purpose'));
        Schema::table('sendportal_subscribers', fn (Blueprint $table) => $table->dropColumn('outreach_only'));
    }
};
