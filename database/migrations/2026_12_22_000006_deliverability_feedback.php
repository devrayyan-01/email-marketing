<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('outreach_events', function (Blueprint $table): void {
            $table->string('bounce_class', 16)->nullable();
        });
        Schema::create('outreach_temporary_holds', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->string('email');
            $table->unsignedBigInteger('last_message_id');
            $table->timestamp('held_until');
            $table->timestamps();
            $table->unique(['workspace_id', 'email']);
            $table->index('held_until');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outreach_temporary_holds');
        Schema::table('outreach_events', function (Blueprint $table): void {
            $table->dropColumn('bounce_class');
        });
    }
};
