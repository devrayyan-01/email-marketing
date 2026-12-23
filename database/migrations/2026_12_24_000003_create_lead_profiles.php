<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('lead_profiles', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedBigInteger('subscriber_id');
            $table->string('company', 191)->nullable();
            $table->string('website', 500)->nullable();
            $table->string('industry', 120)->nullable();
            $table->string('location', 191)->nullable();
            $table->integer('daily_cap')->nullable();
            $table->string('timezone', 64)->nullable();
            $table->unsignedBigInteger('merged_into_id')->nullable();
            $table->timestamps();
            $table->unique(['workspace_id', 'subscriber_id']);
            $table->index(['workspace_id', 'company']);
            $table->index(['workspace_id', 'merged_into_id']);
            $table->foreign('subscriber_id')->references('id')->on('sendportal_subscribers')->cascadeOnDelete();
        });
        Schema::create('lead_saved_filters', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedInteger('user_id');
            $table->string('name', 80);
            $table->json('criteria');
            $table->timestamps();
            $table->index(['workspace_id', 'user_id']);
        });
        Schema::create('lead_merge_audits', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedBigInteger('source_id');
            $table->unsignedBigInteger('target_id');
            $table->unsignedInteger('actor_id');
            $table->timestamp('created_at');
            $table->index(['workspace_id', 'target_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_merge_audits');
        Schema::dropIfExists('lead_saved_filters');
        Schema::dropIfExists('lead_profiles');
    }
};
