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
        Schema::create('tk_external_tools', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('category', 50)->index();
            $table->string('platform', 40)->default('Windows');
            $table->string('url', 255);
            $table->string('description', 350);
            $table->boolean('is_free')->default(true);
            $table->string('notes', 255)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tk_external_tools');
    }
};
