<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tk_purchase_requests', function (Blueprint $table): void {
            $table->string('payment_method', 40)->nullable()->default('transfer')->after('currency');
            $table->decimal('shipping_cost', 15, 2)->default(0)->after('estimated_total');
            $table->decimal('other_fees', 15, 2)->default(0)->after('shipping_cost');
            $table->decimal('discount_amount', 15, 2)->default(0)->after('other_fees');
        });

        Schema::table('tk_purchase_request_items', function (Blueprint $table): void {
            $table->string('platform_name', 80)->nullable()->after('specification');
            $table->decimal('shipping_cost', 15, 2)->default(0)->after('estimated_unit_price');
        });
    }

    public function down(): void
    {
        Schema::table('tk_purchase_request_items', function (Blueprint $table): void {
            $table->dropColumn(['platform_name', 'shipping_cost']);
        });

        Schema::table('tk_purchase_requests', function (Blueprint $table): void {
            $table->dropColumn(['payment_method', 'shipping_cost', 'other_fees', 'discount_amount']);
        });
    }
};
