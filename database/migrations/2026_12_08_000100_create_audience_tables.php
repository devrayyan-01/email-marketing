<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('audience_forms', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('workspace_id')->index();
            $table->uuid('public_id')->unique();
            $table->string('name');
            $table->string('headline');
            $table->text('description')->nullable();
            $table->string('consent_text');
            $table->unsignedInteger('tag_id');
            $table->unsignedInteger('email_service_id');
            $table->string('from_name');
            $table->string('from_email');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        Schema::create('audience_consents', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('workspace_id')->index();
            $table->foreignId('form_id')->constrained('audience_forms')->cascadeOnDelete();
            $table->string('email');
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('status');
            $table->string('token_hash', 64)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('requested_at');
            $table->timestamp('confirmed_at')->nullable();
            $table->ipAddress('request_ip')->nullable();
            $table->ipAddress('confirm_ip')->nullable();
            $table->text('request_user_agent')->nullable();
            $table->text('confirm_user_agent')->nullable();
            $table->text('consent_text');
            $table->unsignedInteger('subscriber_id')->nullable();
            $table->timestamps();
            $table->index(['form_id', 'email']);
            $table->index(['workspace_id', 'status']);
        });
        Schema::create('audience_segments', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('workspace_id')->index();
            $table->string('name');
            $table->unsignedInteger('source_tag_id');
            $table->unsignedInteger('target_tag_id');
            $table->timestamp('refreshed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('audience_welcome_steps', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('workspace_id')->index();
            $table->foreignId('form_id')->constrained('audience_forms')->cascadeOnDelete();
            $table->unsignedSmallInteger('step_number');
            $table->unsignedInteger('delay_minutes');
            $table->string('subject');
            $table->text('content');
            $table->unsignedInteger('campaign_id')->nullable();
            $table->timestamps();
            $table->unique(['form_id', 'step_number']);
        });
        Schema::create('audience_welcome_deliveries', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('workspace_id')->index();
            $table->foreignId('consent_id')->constrained('audience_consents')->cascadeOnDelete();
            $table->foreignId('step_id')->constrained('audience_welcome_steps')->cascadeOnDelete();
            $table->unsignedInteger('message_id')->nullable();
            $table->string('status')->default('pending');
            $table->timestamp('due_at');
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamps();
            $table->unique(['consent_id', 'step_id']);
        });
    }

    public function down(): void
    {
        foreach (['audience_welcome_deliveries', 'audience_welcome_steps', 'audience_segments', 'audience_consents', 'audience_forms'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
