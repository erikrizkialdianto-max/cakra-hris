<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            if (! Schema::hasColumn('attendances', 'location_type')) {
                $table->string('location_type', 20)->default('kantor')->after('status');
            }
            if (! Schema::hasColumn('attendances', 'approval_status')) {
                $table->string('approval_status', 20)->default('approved')->after('location_type');
            }
            if (! Schema::hasColumn('attendances', 'check_in_lat')) {
                $table->decimal('check_in_lat', 10, 7)->nullable();
                $table->decimal('check_in_lng', 10, 7)->nullable();
                $table->decimal('check_out_lat', 10, 7)->nullable();
                $table->decimal('check_out_lng', 10, 7)->nullable();
            }
            if (! Schema::hasColumn('attendances', 'check_in_photo')) {
                $table->string('check_in_photo')->nullable();
                $table->string('check_out_photo')->nullable();
            }
            if (! Schema::hasColumn('attendances', 'kpi_target_in')) {
                $table->text('kpi_target_in')->nullable();
                $table->text('kpi_result_out')->nullable();
            }
            if (! Schema::hasColumn('attendances', 'kpi_achievement_pct')) {
                $table->unsignedTinyInteger('kpi_achievement_pct')->default(0);
                $table->decimal('kpi_supervisor_score', 5, 2)->nullable();
            }
            if (! Schema::hasColumn('attendances', 'approved_by')) {
                $table->foreignId('approved_by')->nullable()->constrained('employees')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
            }
            $table->index(['approval_status', 'attendance_date'], 'idx_att_approval_date');
        });

        Schema::table('branches', function (Blueprint $table) {
            if (! Schema::hasColumn('branches', 'latitude')) {
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->unsignedInteger('radius_meters')->default(100);
            }
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropIndex('idx_att_approval_date');
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn([
                'approved_at', 'location_type', 'approval_status',
                'check_in_lat', 'check_in_lng', 'check_out_lat', 'check_out_lng',
                'check_in_photo', 'check_out_photo',
                'kpi_target_in', 'kpi_result_out', 'kpi_achievement_pct', 'kpi_supervisor_score',
            ]);
        });

        Schema::table('branches', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude', 'radius_meters']);
        });
    }
};
