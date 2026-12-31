<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('mailbox_connections', function (Blueprint $table) {
            $table->boolean('warmup_stopped')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('mailbox_connections', function (Blueprint $table) {
            $table->dropColumn('warmup_stopped');
        });
    }
};
