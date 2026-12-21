<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('workspace_users', fn (Blueprint $t) => $t->boolean('automation_manager')->default(false));
        Schema::create('automations', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('workspace_id')->index();
            $t->string('name');
            $t->unsignedBigInteger('list_id')->nullable();
            $t->boolean('include_existing')->default(true);
            $t->boolean('is_template')->default(false);
            $t->boolean('active')->default(false);
            $t->timestamp('published_at')->nullable();
            $t->jsonb('definition');
            $t->timestamps();
        });
        Schema::create('automation_runs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('automation_id');
            $t->unsignedBigInteger('subscriber_id');
            $t->string('email');
            $t->string('status');
            $t->timestamp('due_at')->nullable();
            $t->jsonb('remaining');
            $t->jsonb('initial_tags');
            $t->unsignedBigInteger('pending_message')->nullable();
            $t->unsignedBigInteger('approved_by')->nullable();
            $t->string('detail')->nullable();
            $t->timestamps();
            $t->unique(['automation_id','subscriber_id']);
            $t->unique(['automation_id','email']);
            $t->index(['status','due_at']);
        });
        Schema::create('automation_messages', function (Blueprint $t) {
            $t->unsignedBigInteger('message_id')->primary();
            $t->unsignedBigInteger('run_id')->index();
        });
        Schema::create('automation_alerts', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('workspace_id')->index();
            $t->unsignedBigInteger('run_id');
            $t->string('body');
            $t->timestamp('created_at');
        });
        Schema::create('automation_visits', function (Blueprint $t) {
            $t->unsignedBigInteger('message_id')->primary();
            $t->timestamp('visited_at');
        });
    }
    public function down(): void
    {
        foreach (['automation_visits','automation_alerts','automation_messages','automation_runs','automations'] as $name) Schema::dropIfExists($name);
        Schema::table('workspace_users', fn (Blueprint $t) => $t->dropColumn('automation_manager'));
    }
};
