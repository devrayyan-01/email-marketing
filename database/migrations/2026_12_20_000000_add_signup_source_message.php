<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('audience_consents', function (Blueprint $table) {
            $table->unsignedInteger('source_message_id')->nullable()->index();
            $table->foreign('source_message_id')->references('id')->on('sendportal_messages')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('audience_consents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('source_message_id');
        });
    }
};
