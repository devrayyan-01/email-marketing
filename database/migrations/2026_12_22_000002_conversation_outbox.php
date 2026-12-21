<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('conversation_outbox', function (Blueprint $t) {
            $t->unsignedBigInteger('message_id')->primary();
            $t->unsignedBigInteger('workspace_id');
            $t->unsignedBigInteger('parent_id');
            $t->unsignedBigInteger('draft_id')->unique();
            $t->unsignedBigInteger('authorized_by');
            $t->text('body');
            $t->timestamp('created_at');
        });
    }
    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::table('conversation_outbox')->exists()) {
            throw new RuntimeException('Preserve the reply mapping before rolling back.');
        }
        Schema::drop('conversation_outbox');
    }
};
