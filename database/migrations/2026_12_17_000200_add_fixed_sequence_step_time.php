<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('outreach_sequence_steps', fn (Blueprint $table) => $table->dateTime('scheduled_at')->nullable()->after('delay_hours'));
    }

    public function down(): void
    {
        Schema::table('outreach_sequence_steps', fn (Blueprint $table) => $table->dropColumn('scheduled_at'));
    }
};
