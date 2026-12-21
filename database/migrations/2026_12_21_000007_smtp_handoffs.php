<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('smtp_handoffs', function (Blueprint $table): void {
            // The dispatch transaction already holds the message lock. A foreign
            // key back to that row would block this independent commit.
            $table->unsignedBigInteger('message_id')->primary();
            $table->unsignedBigInteger('workspace_id');
            $table->uuid('attempt')->unique();
            $table->timestamp('started_at');
        });
    }

    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::table('smtp_handoffs')->exists()) {
            throw new RuntimeException('Resolve outstanding SMTP handoffs before rolling back.');
        }
        Schema::drop('smtp_handoffs');
    }
};
