<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tk_documents', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->index();
            $table->string('doc_code', 50)->unique();
            $table->string('slug', 180)->unique();
            $table->string('title', 180);
            $table->string('category', 60)->index();
            $table->string('summary', 400);
            $table->mediumText('content');
            $table->string('version', 20)->default('1.0');
            $table->string('status', 20)->default('published')->index();
            $table->unsignedInteger('author_id')->nullable();
            $table->unsignedInteger('updated_by_id')->nullable();
            $table->timestamps();

            $table->foreign('author_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('updated_by_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tk_documents');
    }
};
