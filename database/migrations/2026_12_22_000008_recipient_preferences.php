<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('recipient_preferences', function (Blueprint $table): void {
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedBigInteger('subscriber_id');
            $table->boolean('newsletter_enabled')->default(true);
            $table->boolean('follow_up_enabled')->default(true);
            $table->timestamps();
            $table->primary(['workspace_id', 'subscriber_id']);
        });
        Schema::table('conversation_items', function (Blueprint $table): void {
            $table->unsignedBigInteger('parent_message_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('conversation_items', fn (Blueprint $table) => $table->dropColumn('parent_message_id'));
        Schema::dropIfExists('recipient_preferences');
    }
};
