<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('delivery_permissions', function (Blueprint $table): void {
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedBigInteger('subscriber_id');
            $table->string('email');
            $table->timestamp('consented_at');
            $table->string('evidence');
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['workspace_id','subscriber_id','email']);
        });
        Schema::table('audience_consents', function (Blueprint $table): void {
            $table->index(['workspace_id','subscriber_id','email'], 'consent_lookup');
        });
    }

    public function down(): void
    {
        Schema::table('audience_consents', fn (Blueprint $table) => $table->dropIndex('consent_lookup'));
        Schema::dropIfExists('delivery_permissions');
    }
};
