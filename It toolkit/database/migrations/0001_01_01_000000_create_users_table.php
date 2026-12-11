<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel users bersama dengan Snipe-IT (hanya dibuat di environment kosong/SQLite testing).
     */
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->increments('id');
                $table->string('first_name', 191)->nullable();
                $table->string('last_name', 191)->nullable();
                $table->string('username', 191)->nullable()->index();
                $table->string('email', 191)->nullable()->index();
                $table->string('password', 191);
                $table->boolean('activated')->default(true);
                $table->unsignedInteger('department_id')->nullable()->index();
                $table->unsignedInteger('location_id')->nullable()->index();
                $table->string('jobtitle', 191)->nullable();
                $table->timestamp('last_login')->nullable();
                $table->boolean('ldap_import')->default(false);
                $table->boolean('show_in_list')->default(true);
                $table->boolean('two_factor_enrolled')->default(false);
                $table->boolean('two_factor_optin')->default(false);
                $table->boolean('autoassign_licenses')->default(true);
                $table->boolean('enable_sounds')->default(false);
                $table->boolean('enable_confetti')->default(false);
                $table->rememberToken();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table) {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }

        if (! Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->unsignedInteger('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
