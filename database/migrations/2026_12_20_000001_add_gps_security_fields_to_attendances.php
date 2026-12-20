<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->float('check_in_gps_accuracy')->nullable()->after('check_in_lng');
            $table->timestamp('check_in_captured_at')->nullable()->after('check_in_gps_accuracy');
            $table->float('check_out_gps_accuracy')->nullable()->after('check_out_lng');
            $table->timestamp('check_out_captured_at')->nullable()->after('check_out_gps_accuracy');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn([
                'check_in_gps_accuracy',
                'check_in_captured_at',
                'check_out_gps_accuracy',
                'check_out_captured_at',
            ]);
        });
    }
};
