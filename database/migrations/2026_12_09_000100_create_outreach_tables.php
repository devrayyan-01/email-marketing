<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('outreach_quota_lock', function (Blueprint $table): void {
            $table->unsignedSmallInteger('id')->primary();
        });
        DB::table('outreach_quota_lock')->insert(['id' => 1]);

        Schema::create('outreach_daily_usage', function (Blueprint $table): void {
            $table->date('usage_date')->primary();
            $table->unsignedInteger('sent_count')->default(0);
        });

        Schema::create('outreach_minute_usage', function (Blueprint $table): void {
            $table->timestamp('usage_minute')->primary();
            $table->unsignedInteger('sent_count')->default(0);
        });

        Schema::create('outreach_deferred_messages', function (Blueprint $table): void {
            $table->unsignedBigInteger('message_id')->primary();
            $table->timestamp('retry_at');
            $table->string('reason', 24);
            $table->timestamps();
            $table->index('retry_at');
        });

        Schema::create('outreach_suppressions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->string('email');
            $table->string('reason', 24);
            $table->timestamps();
            $table->unique(['workspace_id', 'email']);
        });

        Schema::create('outreach_replies', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->string('email');
            $table->timestamp('last_replied_at');
            $table->unique(['workspace_id', 'email']);
        });

        Schema::create('outreach_events', function (Blueprint $table): void {
            $table->id();
            $table->string('provider', 80);
            $table->string('external_event_id', 191);
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedBigInteger('message_id');
            $table->string('event_type', 24);
            $table->timestamp('occurred_at');
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['provider', 'external_event_id']);
            $table->index(['workspace_id', 'event_type', 'created_at']);
            $table->index(['message_id', 'event_type']);
        });

        Schema::create('outreach_senders', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->string('name');
            $table->string('email');
            $table->string('reply_to');
            $table->string('domain');
            $table->string('dns_status', 24)->default('unverified');
            $table->timestamps();
            $table->unique(['workspace_id', 'email']);
        });

        Schema::create('outreach_sequences', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->string('name');
            $table->boolean('active')->default(false);
            $table->timestamps();
            $table->index(['workspace_id', 'active']);
        });

        Schema::create('outreach_sequence_steps', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('sequence_id');
            $table->unsignedBigInteger('campaign_id');
            $table->unsignedSmallInteger('position');
            $table->unsignedInteger('delay_hours')->default(0);
            $table->timestamps();
            $table->unique(['sequence_id', 'position']);
        });

        Schema::create('outreach_enrollments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedBigInteger('sequence_id');
            $table->unsignedBigInteger('subscriber_id');
            $table->string('status', 24)->default('active');
            $table->timestamp('started_at')->useCurrent();
            $table->timestamps();
            $table->unique(['sequence_id', 'subscriber_id']);
            $table->index(['workspace_id', 'status']);
        });

        Schema::create('outreach_sequence_messages', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('enrollment_id');
            $table->unsignedBigInteger('step_id');
            $table->unsignedBigInteger('message_id');
            $table->unique(['enrollment_id', 'step_id']);
            $table->unique('message_id');
        });
    }

    public function down(): void
    {
        foreach (['outreach_sequence_messages', 'outreach_enrollments', 'outreach_sequence_steps', 'outreach_sequences', 'outreach_senders', 'outreach_events', 'outreach_replies', 'outreach_suppressions', 'outreach_deferred_messages', 'outreach_minute_usage', 'outreach_daily_usage', 'outreach_quota_lock'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
