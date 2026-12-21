<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('automations', function (Blueprint $table): void {
            $table->unsignedInteger('version')->default(0);
            $table->string('draft_name', 120)->nullable();
            $table->jsonb('draft_definition')->nullable();
            $table->unsignedInteger('draft_base_version')->nullable();
            $table->unsignedInteger('draft_revision')->default(0);
        });
        DB::table('automations')->whereNotNull('published_at')->update(['version'=>1]);
        Schema::table('automation_runs', function (Blueprint $table): void {
            $table->boolean('version_paused')->default(false)->index();
        });
    }

    public function down(): void
    {
        Schema::table('automation_runs', fn (Blueprint $table) => $table->dropColumn('version_paused'));
        Schema::table('automations', fn (Blueprint $table) => $table->dropColumn(['version','draft_name','draft_definition','draft_base_version','draft_revision']));
    }
};
