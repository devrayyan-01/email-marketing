<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('workspace_send_controls', function (Blueprint $t) {
            $t->unsignedBigInteger('workspace_id')->primary();
            $t->boolean('paused')->default(false);
            $t->unsignedInteger('daily_cap')->nullable();
            $t->timestamp('updated_at');
        });
        Schema::create('marketing_audit', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('workspace_id');
            $t->unsignedBigInteger('user_id')->nullable();
            $t->unsignedBigInteger('campaign_id')->nullable();
            $t->string('action');
            $t->string('record')->nullable();
            $t->timestamp('created_at');
            $t->index(['workspace_id','campaign_id','id']);
            $t->index(['workspace_id','id']);
        });
        Schema::create('marketing_incidents', function (Blueprint $t) {
            $t->unsignedBigInteger('message_id')->primary();
            $t->unsignedBigInteger('workspace_id')->index();
            $t->string('reason');
            $t->boolean('retryable');
            $t->timestamp('updated_at');
        });
        DB::statement('CREATE INDEX marketing_contact_window ON sendportal_messages (workspace_id, lower(recipient_email), sent_at DESC) WHERE sent_at IS NOT NULL');
    }

    public function down(): void
    {
        Schema::table('sendportal_messages',fn (Blueprint $t) => $t->dropIndex('marketing_contact_window'));
        Schema::dropIfExists('marketing_incidents');
        Schema::dropIfExists('marketing_audit');
        Schema::dropIfExists('workspace_send_controls');
    }
};
