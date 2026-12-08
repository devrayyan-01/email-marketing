<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('outreach_events', function (Blueprint $table) {
            $table->string('reply_from')->nullable();
            $table->text('reply_subject')->nullable();
            $table->text('reply_text')->nullable();
            $table->index(['workspace_id', 'event_type', 'occurred_at', 'id'], 'outreach_reply_order');
        });
    }

    public function down(): void
    {
        Schema::table('outreach_events', function (Blueprint $table) {
            $table->dropIndex('outreach_reply_order');
            $table->dropColumn(['reply_from', 'reply_subject', 'reply_text']);
        });
    }
};
