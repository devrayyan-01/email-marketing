<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('workflow_statuses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->string('scope', 16);
            $table->string('name', 64);
            $table->string('normalized', 64);
            $table->unique(['workspace_id','scope','normalized']);
        });
        foreach (['sendportal_campaigns','sendportal_subscribers'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->foreignId('workflow_status_id')->nullable()->constrained('workflow_statuses')->nullOnDelete());
        }
    }

    public function down(): void
    {
        foreach (['sendportal_campaigns','sendportal_subscribers'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropConstrainedForeignId('workflow_status_id'));
        }
        Schema::dropIfExists('workflow_statuses');
    }
};
