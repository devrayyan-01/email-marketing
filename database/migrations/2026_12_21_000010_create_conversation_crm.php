<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('conversation_crm', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedBigInteger('subscriber_id');
            $table->unsignedInteger('assignee_id')->nullable();
            $table->string('stage', 24)->default('new');
            $table->string('interest', 24)->default('unknown');
            $table->boolean('out_of_office')->default(false);
            $table->boolean('follow_up_paused')->default(false);
            $table->unsignedSmallInteger('score')->default(0);
            $table->json('custom_fields')->nullable();
            $table->timestamp('remind_at')->nullable();
            $table->timestamps();
            $table->unique(['workspace_id', 'subscriber_id']);
            $table->index(['workspace_id', 'assignee_id', 'remind_at']);
        });
        Schema::create('conversation_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedBigInteger('subscriber_id');
            $table->unsignedInteger('author_id');
            $table->string('kind', 20);
            $table->text('body');
            $table->timestamps();
            $table->index(['workspace_id', 'subscriber_id', 'created_at']);
        });
        Schema::create('conversation_saved_replies', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->string('title', 120);
            $table->text('body');
            $table->timestamps();
            $table->index('workspace_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversation_saved_replies');
        Schema::dropIfExists('conversation_items');
        Schema::dropIfExists('conversation_crm');
    }
};
