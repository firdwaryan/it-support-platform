<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tk_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('actor_name', 120);
            $table->string('action', 40)->index();
            $table->string('entity_type', 60)->index();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('entity_label', 160);
            $table->string('summary', 255);
            $table->json('changes')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tk_audit_logs');
    }
};
