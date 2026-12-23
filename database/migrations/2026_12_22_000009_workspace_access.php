<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('workspace_users', function (Blueprint $table) {
            $table->boolean('workspace_admin')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('workspace_users', function (Blueprint $table) {
            $table->dropColumn('workspace_admin');
        });
    }
};
