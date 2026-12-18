<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('actor_name', 120)->default('system');
            $table->string('action', 40);
            $table->string('entity', 40);
            $table->string('entity_id', 40)->nullable();
            $table->text('detail')->nullable();
            $table->string('ip', 60)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['entity', 'created_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('employee')->after('password');
            $table->foreignId('employee_id')->nullable()->after('role')->constrained()->nullOnDelete();
            $table->boolean('active')->default(true)->after('employee_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('employee_id');
            $table->dropColumn(['role', 'active']);
        });

        Schema::dropIfExists('activity_logs');
    }
};
