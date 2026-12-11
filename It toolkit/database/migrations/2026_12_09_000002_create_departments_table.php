<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel departments & companies bersama dengan Snipe-IT
     * (hanya dibuat di environment kosong/SQLite testing).
     */
    public function up(): void
    {
        if (! Schema::hasTable('companies')) {
            Schema::create('companies', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name', 191);
                $table->string('email', 191)->nullable();
                $table->string('phone', 191)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('departments')) {
            Schema::create('departments', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name', 191);
                $table->text('notes')->nullable();
                $table->unsignedInteger('company_id')->nullable();
                $table->unsignedInteger('location_id')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('departments');
        Schema::dropIfExists('companies');
    }
};
