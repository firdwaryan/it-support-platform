<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel ITAM bersama (hanya dibuat di environment kosong/SQLite testing)
        if (! Schema::hasTable('categories')) {
            Schema::create('categories', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name', 191);
                $table->string('category_type', 191)->default('asset');
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('status_labels')) {
            Schema::create('status_labels', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name', 191);
                $table->boolean('deployable')->default(false);
                $table->boolean('pending')->default(false);
                $table->boolean('archived')->default(false);
                $table->string('color', 10)->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('models')) {
            Schema::create('models', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name', 191);
                $table->string('model_number', 191)->nullable();
                $table->unsignedInteger('category_id')->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('assets')) {
            Schema::create('assets', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name', 191)->nullable();
                $table->string('asset_tag', 191)->nullable()->index();
                $table->unsignedInteger('model_id')->nullable();
                $table->string('serial', 191)->nullable()->index();
                $table->unsignedInteger('assigned_to')->nullable();
                $table->string('assigned_type', 191)->nullable();
                $table->unsignedInteger('status_id')->nullable();
                $table->unsignedInteger('location_id')->nullable();
                $table->unsignedInteger('department_id')->nullable();
                $table->unsignedInteger('supplier_id')->nullable();
                $table->unsignedInteger('company_id')->nullable();
                $table->date('purchase_date')->nullable();
                $table->decimal('purchase_cost', 20, 2)->nullable();
                $table->string('order_number', 191)->nullable();
                $table->integer('warranty_months')->nullable();
                $table->text('notes')->nullable();
                $table->string('_snipeit_mac_address_1', 191)->nullable();
                $table->string('_snipeit_ip_address_2', 191)->nullable();
                $table->string('_snipeit_hostname_3', 191)->nullable();
                $table->string('_snipeit_gateway_4', 191)->nullable();
                $table->string('_snipeit_subnet_mask_5', 191)->nullable();
                $table->string('_snipeit_vlan_6', 191)->nullable();
                $table->string('_snipeit_user_logon_7', 191)->nullable();
                $table->string('_snipeit_anydesk_id_8', 191)->nullable();
                $table->string('_snipeit_ekstensi_ip_phone_9', 191)->nullable();
                $table->string('_snipeit_jaringan_koneksi_10', 191)->nullable();
                $table->string('_snipeit_akses_internet_11', 191)->nullable();
                $table->string('_snipeit_remote_ip_rustdesk_22', 191)->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        Schema::create('tk_diagnostic_reports', function (Blueprint $table) {
            $table->id();
            $table->string('report_code', 40)->unique();
            $table->string('hostname', 120)->index();
            $table->string('serial_number', 120)->nullable()->index();
            $table->string('device_user', 120)->nullable();
            $table->unsignedInteger('department_id')->nullable();
            $table->unsignedInteger('location_id')->nullable();
            $table->foreignId('script_id')->nullable()->constrained('tk_scripts')->nullOnDelete();
            $table->unsignedInteger('technician_id')->nullable();
            $table->unsignedInteger('asset_id')->nullable();
            $table->string('symptom', 200);
            $table->string('verdict', 30)->default('inconclusive')->index();
            $table->string('summary', 500);
            $table->mediumText('raw_output')->nullable();
            $table->timestamp('checked_at')->useCurrent()->index();
            $table->timestamps();

            $table->foreign('department_id')->references('id')->on('departments')->nullOnDelete();
            $table->foreign('location_id')->references('id')->on('locations')->nullOnDelete();
            $table->foreign('technician_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('asset_id')->references('id')->on('assets')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tk_diagnostic_reports');
    }
};
