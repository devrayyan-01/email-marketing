<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('marketing_amounts', function (Blueprint $t) {
            $t->unsignedBigInteger('workspace_id');
            $t->string('kind',16);
            $t->unsignedBigInteger('record_id');
            $t->decimal('amount',14,2);
            $t->timestamp('updated_at');
            $t->primary(['workspace_id','kind','record_id']);
        });
        Schema::create('marketing_reports', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('workspace_id');
            $t->string('name',100);
            $t->string('cadence',12)->nullable();
            $t->date('starts');
            $t->date('ends');
            $t->jsonb('summary');
            $t->timestamp('created_at');
            $t->unique(['workspace_id','cadence','starts']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('marketing_reports');
        Schema::dropIfExists('marketing_amounts');
    }
};
