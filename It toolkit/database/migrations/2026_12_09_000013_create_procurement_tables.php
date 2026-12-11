<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tk_purchase_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('pr_number', 40)->unique();
            $table->string('title', 180);
            $table->string('category', 40)->index();
            $table->string('priority', 20)->default('normal')->index();
            $table->string('status', 25)->default('draft')->index();

            $table->unsignedInteger('requester_id')->nullable();
            $table->string('requester_name', 120);
            $table->unsignedInteger('department_id')->nullable();
            $table->unsignedInteger('location_id')->nullable();

            $table->date('needed_by')->nullable();
            $table->text('justification');
            $table->string('currency', 10)->default('IDR');
            $table->decimal('estimated_total', 15, 2)->default(0);

            // Persetujuan Supervisor IT
            $table->unsignedInteger('approved_by')->nullable();
            $table->string('approved_by_name', 120)->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->text('approval_notes')->nullable();

            // Proses Procurement / Purchasing (terhubung ke tabel bersama suppliers)
            $table->unsignedInteger('supplier_id')->nullable();
            $table->string('vendor_name', 150)->nullable();
            $table->string('vendor_contact', 120)->nullable();
            $table->string('po_number', 60)->nullable()->index();
            $table->decimal('actual_total', 15, 2)->nullable();
            $table->date('ordered_at')->nullable();
            $table->date('expected_delivery_date')->nullable();
            $table->date('received_at')->nullable();
            $table->text('purchasing_notes')->nullable();

            $table->timestamps();

            $table->foreign('requester_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('department_id')->references('id')->on('departments')->nullOnDelete();
            $table->foreign('location_id')->references('id')->on('locations')->nullOnDelete();
            $table->foreign('approved_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('supplier_id')->references('id')->on('suppliers')->nullOnDelete();
        });

        Schema::create('tk_purchase_request_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('purchase_request_id')->constrained('tk_purchase_requests')->cascadeOnDelete();
            $table->string('item_name', 160);
            $table->string('specification', 255)->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->string('unit', 30)->default('unit');
            $table->decimal('estimated_unit_price', 15, 2)->default(0);
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('tk_procurement_activities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('purchase_request_id')->constrained('tk_purchase_requests')->cascadeOnDelete();
            $table->unsignedInteger('actor_id')->nullable();
            $table->string('actor_name', 120);
            $table->string('action', 40)->index();
            $table->string('from_status', 25)->nullable();
            $table->string('to_status', 25)->nullable();
            $table->string('summary', 255);
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->foreign('actor_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('tk_procurement_notifications', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('user_id');
            $table->foreignId('purchase_request_id')->constrained('tk_purchase_requests')->cascadeOnDelete();
            $table->string('title', 160);
            $table->string('message', 255);
            $table->string('type', 30)->index();
            $table->timestamp('read_at')->nullable()->index();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['user_id', 'read_at']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tk_procurement_notifications');
        Schema::dropIfExists('tk_procurement_activities');
        Schema::dropIfExists('tk_purchase_request_items');
        Schema::dropIfExists('tk_purchase_requests');
    }
};
