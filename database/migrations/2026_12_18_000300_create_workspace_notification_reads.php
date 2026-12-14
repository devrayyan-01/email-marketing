<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('workspace_notification_reads', function (Blueprint $table) {
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('event_key', 48);
            $table->primary(['workspace_id', 'user_id', 'event_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workspace_notification_reads');
    }
};
