<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Previous elapsed time cannot establish which days had live traffic.
        Schema::table('mailbox_connections', function (Blueprint $table) {
            $table->smallInteger('warmup_days')->default(0);
            $table->date('warmup_last_day')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('mailbox_connections', function (Blueprint $table) {
            $table->dropColumn(['warmup_days', 'warmup_last_day']);
        });
    }
};
