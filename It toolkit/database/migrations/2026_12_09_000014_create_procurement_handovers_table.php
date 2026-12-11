<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tk_procurement_handovers', function (Blueprint $table): void {
            $table->id();
            $table->string('handover_code', 40)->unique();
            $table->foreignId('purchase_request_id')->constrained('tk_purchase_requests')->cascadeOnDelete();
            $table->date('handover_date')->index();

            $table->string('recipient_name', 120);
            $table->string('recipient_title', 120)->nullable();
            $table->unsignedInteger('department_id')->nullable();
            $table->unsignedInteger('location_id')->nullable();

            $table->unsignedInteger('handed_over_by')->nullable();
            $table->string('handed_over_by_name', 120);

            $table->text('items_summary');
            $table->text('condition_notes')->nullable();

            $table->timestamps();

            $table->foreign('department_id')->references('id')->on('departments')->nullOnDelete();
            $table->foreign('location_id')->references('id')->on('locations')->nullOnDelete();
            $table->foreign('handed_over_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tk_procurement_handovers');
    }
};
