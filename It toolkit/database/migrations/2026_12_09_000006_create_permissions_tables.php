<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tk_permissions', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name', 120);
            $table->string('module', 60)->index();
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('tk_role_permission', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained('tk_roles')->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained('tk_permissions')->cascadeOnDelete();

            $table->primary(['role_id', 'permission_id']);
        });

        Schema::create('tk_user_roles', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id')->unique();
            $table->foreignId('role_id')->constrained('tk_roles')->cascadeOnDelete();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tk_user_roles');
        Schema::dropIfExists('tk_role_permission');
        Schema::dropIfExists('tk_permissions');
    }
};
