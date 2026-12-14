<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('campaign_reviewers', function (Blueprint $table) {
            $table->unsignedInteger('workspace_id');
            $table->unsignedInteger('campaign_id');
            $table->unsignedInteger('user_id');
            $table->primary(['campaign_id', 'user_id']);
            $table->foreign('campaign_id')->references('id')->on('sendportal_campaigns')->cascadeOnDelete();
            $table->foreign(['workspace_id', 'user_id'])->references(['workspace_id', 'user_id'])
                ->on('workspace_users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_reviewers');
    }
};
