<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tk_procurement_handovers')) {
            Schema::table('tk_procurement_handovers', function (Blueprint $table): void {
                $table->unsignedBigInteger('purchase_request_id')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tk_procurement_handovers')) {
            Schema::table('tk_procurement_handovers', function (Blueprint $table): void {
                $table->unsignedBigInteger('purchase_request_id')->nullable(false)->change();
            });
        }
    }
};
