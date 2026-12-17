<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Nullable para permitir que el Superadmin no pertenezca a ninguna empresa
            $table->foreignUuid('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->string('employee_code', 30)->nullable()->after('name');
            $table->string('phone', 20)->nullable()->after('email');
            $table->boolean('allow_remote_checkin')->default(false)->after('password'); // Candado GPS por empleado
            $table->boolean('is_active')->default(true)->after('allow_remote_checkin');

            $table->unique(['company_id', 'employee_code']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['company_id', 'employee_code']);
            $table->dropForeign(['company_id']);
            $table->dropColumn(['company_id', 'employee_code', 'phone', 'allow_remote_checkin', 'is_active']);
        });
    }
};