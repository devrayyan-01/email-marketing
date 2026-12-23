<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('automations', function (Blueprint $table): void {
            $table->string('goal', 24)->nullable();
            $table->jsonb('draft_settings')->nullable();
            $table->boolean('working_hours_only')->default(false);
            $table->boolean('weekends_allowed')->default(true);
            $table->time('workday_start')->default('09:00');
            $table->time('workday_end')->default('17:00');
        });
        Schema::table('automation_runs', function (Blueprint $table): void {
            $table->boolean('lead_paused')->default(false);
            $table->unsignedInteger('step_count')->default(0);
            $table->timestamp('completed_at')->nullable();
        });
        Schema::create('automation_run_events', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('automation_id')->index();
            $table->unsignedBigInteger('run_id')->index();
            $table->unsignedBigInteger('subscriber_id');
            $table->string('step_type', 24);
            $table->string('step_key', 64)->nullable();
            $table->string('outcome', 24);
            $table->string('detail', 240)->nullable();
            $table->timestamp('created_at');
            $table->index(['automation_id','step_key','outcome']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('automation_run_events');
        Schema::table('automation_runs', fn (Blueprint $table) => $table->dropColumn(['lead_paused','step_count','completed_at']));
        Schema::table('automations', fn (Blueprint $table) => $table->dropColumn(['goal','draft_settings','working_hours_only','weekends_allowed','workday_start','workday_end']));
    }
};
