<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel locations & suppliers bersama dengan Snipe-IT
     * (hanya dibuat di environment kosong/SQLite testing).
     */
    public function up(): void
    {
        if (! Schema::hasTable('locations')) {
            Schema::create('locations', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name', 191)->nullable();
                $table->string('address', 191)->nullable();
                $table->string('city', 191)->nullable();
                $table->text('notes')->nullable();
                $table->unsignedInteger('company_id')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('suppliers')) {
            Schema::create('suppliers', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name', 191);
                $table->string('address', 191)->nullable();
                $table->string('city', 191)->nullable();
                $table->string('phone', 35)->nullable();
                $table->string('email', 150)->nullable();
                $table->string('contact', 100)->nullable();
                $table->text('notes')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('locations');
    }
};
