<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tk_activity_reports', function (Blueprint $table) {
            $table->id();
            $table->string('activity_code', 50)->unique();
            $table->date('activity_date')->index();
            $table->string('title', 180);
            $table->string('category', 60)->index();
            $table->unsignedInteger('department_id')->nullable();
            $table->unsignedInteger('location_id')->nullable();
            $table->string('requester_name', 120)->nullable();
            $table->unsignedInteger('technician_id')->nullable();
            $table->unsignedInteger('asset_id')->nullable();
            $table->string('status', 30)->default('completed')->index();
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->text('description');
            $table->text('resolution')->nullable();
            $table->timestamps();

            $table->foreign('department_id')->references('id')->on('departments')->nullOnDelete();
            $table->foreign('location_id')->references('id')->on('locations')->nullOnDelete();
            $table->foreign('technician_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('asset_id')->references('id')->on('assets')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tk_activity_reports');
    }
};
