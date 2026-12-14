<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('outreach_sequences', function (Blueprint $table) {
            $table->string('audience_source_type', 16)->nullable();
            $table->unsignedBigInteger('audience_source_id')->nullable();
        });
        Schema::table('outreach_sequence_steps', function (Blueprint $table) {
            $table->string('routing', 24)->default('standard');
            $table->unsignedBigInteger('alternate_campaign_id')->nullable();
        });
        Schema::table('outreach_sequence_messages', function (Blueprint $table) {
            $table->string('variant', 1)->default('A');
        });
    }

    public function down(): void
    {
        Schema::table('outreach_sequences', fn (Blueprint $table) => $table->dropColumn(['audience_source_type','audience_source_id']));
        Schema::table('outreach_sequence_messages', fn (Blueprint $table) => $table->dropColumn('variant'));
        Schema::table('outreach_sequence_steps', fn (Blueprint $table) => $table->dropColumn(['routing','alternate_campaign_id']));
    }
};
