<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('workspaces', function (Blueprint $table): void {
            $table->boolean('campaign_review_required')->default(false);
        });

        Schema::create('campaign_design_versions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedBigInteger('campaign_id');
            $table->unsignedInteger('version');
            $table->longText('design_json');
            $table->longText('rendered_html');
            $table->string('content_sha256', 64);
            $table->unsignedBigInteger('created_by');
            $table->timestamps();
            $table->unique(['workspace_id', 'campaign_id', 'version'], 'campaign_design_version_unique');
            $table->index(['workspace_id', 'campaign_id', 'id']);
        });

        Schema::create('campaign_review_requests', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedBigInteger('campaign_id');
            $table->unsignedBigInteger('design_version_id');
            $table->string('status', 20);
            $table->unsignedBigInteger('requested_by');
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['workspace_id', 'campaign_id', 'status']);
        });

        Schema::create('campaign_editor_assets', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('workspace_id');
            $table->string('path');
            $table->string('mime', 50);
            $table->unsignedInteger('bytes');
            $table->unsignedBigInteger('uploaded_by');
            $table->timestamps();
            $table->index('workspace_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_editor_assets');
        Schema::dropIfExists('campaign_review_requests');
        Schema::dropIfExists('campaign_design_versions');
        Schema::table('workspaces', function (Blueprint $table): void {
            $table->dropColumn('campaign_review_required');
        });
    }
};
