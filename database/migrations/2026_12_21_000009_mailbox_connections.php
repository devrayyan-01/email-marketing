<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('mailbox_connections', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedBigInteger('email_service_id');
            $table->string('provider', 32);
            $table->string('address');
            $table->string('label', 120);
            $table->unsignedInteger('daily_limit')->default(100);
            $table->unsignedInteger('minute_limit')->default(5);
            $table->string('imap_host')->nullable();
            $table->unsignedSmallInteger('imap_port')->nullable();
            $table->boolean('imap_tls')->default(true);
            $table->string('oauth_profile', 48)->nullable();
            $table->timestamp('ramp_started_at')->nullable();
            $table->timestamp('credential_expires_at')->nullable();
            $table->string('pause_reason', 80)->nullable();
            $table->timestamp('paused_at')->nullable();
            $table->timestamps();
            $table->unique(['workspace_id', 'email_service_id', 'address'], 'mailbox_service_address_unique');
            $table->index(['workspace_id', 'address']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mailbox_connections');
    }
};
