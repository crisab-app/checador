<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            if (!Schema::hasColumn('companies', 'company_code')) {
                $table->string('company_code', 20)->nullable()->unique()->after('name');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'rfc')) {
                $table->string('rfc', 13)->nullable()->after('employee_number');
            }

            $table->unique(['company_id', 'rfc'], 'users_company_rfc_unique');
            $table->unique(['company_id', 'pin'], 'users_company_pin_unique');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_company_rfc_unique');
            $table->dropUnique('users_company_pin_unique');
            if (Schema::hasColumn('users', 'rfc')) {
                $table->dropColumn('rfc');
            }
        });

        Schema::table('companies', function (Blueprint $table) {
            if (Schema::hasColumn('companies', 'company_code')) {
                $table->dropColumn('company_code');
            }
        });
    }
};