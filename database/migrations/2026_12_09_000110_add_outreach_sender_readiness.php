<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('outreach_senders', function (Blueprint $table): void {
            $table->string('dkim_selector', 80)->nullable();
            $table->string('spf_status', 24)->default('unchecked');
            $table->string('dkim_status', 24)->default('unchecked');
            $table->string('dmarc_status', 24)->default('unchecked');
            $table->timestamp('dns_checked_at')->nullable();
            $table->string('dns_error')->nullable();
        });
        Schema::create('outreach_campaign_senders', function (Blueprint $table): void {
            $table->unsignedBigInteger('campaign_id')->primary();
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedBigInteger('sender_id');
            $table->timestamps();
            $table->index(['workspace_id', 'sender_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outreach_campaign_senders');
        Schema::table('outreach_senders', function (Blueprint $table): void {
            $table->dropColumn(['dkim_selector', 'spf_status', 'dkim_status', 'dmarc_status', 'dns_checked_at', 'dns_error']);
        });
    }
};
