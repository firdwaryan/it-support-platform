<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            if (! Schema::hasColumn('categories', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('category_type');
            }
            if (! Schema::hasColumn('categories', 'approval_status')) {
                $table->string('approval_status', 20)->default('approved')->after('is_active');
            }
            if (! Schema::hasColumn('categories', 'requested_by')) {
                $table->unsignedBigInteger('requested_by')->nullable()->after('approval_status');
            }
            if (! Schema::hasColumn('categories', 'reviewed_by')) {
                $table->unsignedBigInteger('reviewed_by')->nullable()->after('requested_by');
            }
            if (! Schema::hasColumn('categories', 'reviewed_at')) {
                $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
            }
            if (! Schema::hasColumn('categories', 'review_notes')) {
                $table->text('review_notes')->nullable()->after('reviewed_at');
            }
            if (! Schema::hasColumn('categories', 'default_fieldset_id')) {
                $table->unsignedBigInteger('default_fieldset_id')->nullable()->after('review_notes');
            }
        });

        Schema::table('assets', function (Blueprint $table) {
            if (! Schema::hasColumn('assets', 'department_id')) {
                $table->unsignedBigInteger('department_id')->nullable()->after('location_id')->index();
            }
        });

        // Ensure explicit ITAM maintenance & troubleshooting types exist
        if (Schema::hasTable('maintenance_types')) {
            $now = now();
            $defaults = [
                ['name' => 'Troubleshooting', 'tag_color' => '#dc2626'],
                ['name' => 'Maintenance Rutin', 'tag_color' => '#0284c7'],
                ['name' => 'Perbaikan / Servis', 'tag_color' => '#d97706'],
                ['name' => 'Upgrade', 'tag_color' => '#16a34a'],
            ];

            foreach ($defaults as $type) {
                $exists = DB::table('maintenance_types')
                    ->whereRaw('LOWER(name) = ?', [strtolower($type['name'])])
                    ->whereNull('deleted_at')
                    ->exists();

                if (! $exists) {
                    DB::table('maintenance_types')->insert([
                        'name' => $type['name'],
                        'tag_color' => $type['tag_color'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $cols = array_filter([
                'is_active',
                'approval_status',
                'requested_by',
                'reviewed_by',
                'reviewed_at',
                'review_notes',
                'default_fieldset_id',
            ], fn ($col) => Schema::hasColumn('categories', $col));

            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('assets', function (Blueprint $table) {
            if (Schema::hasColumn('assets', 'department_id')) {
                $table->dropIndex(['department_id']);
                $table->dropColumn('department_id');
            }
        });
    }
};
