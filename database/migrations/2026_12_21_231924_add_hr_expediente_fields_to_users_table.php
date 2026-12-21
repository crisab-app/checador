<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            if (!Schema::hasColumn('companies', 'registro_patronal_imss')) {
                $table->string('registro_patronal_imss', 20)->nullable()->after('company_code');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            // 1. Fiscales y Seguridad Social
            if (!Schema::hasColumn('users', 'curp')) {
                $table->string('curp', 18)->nullable()->after('rfc');
            }
            if (!Schema::hasColumn('users', 'nss_imss')) {
                $table->string('nss_imss', 11)->nullable()->after('curp');
            }
            if (!Schema::hasColumn('users', 'codigo_postal')) {
                $table->string('codigo_postal', 5)->nullable()->after('nss_imss');
            }
            if (!Schema::hasColumn('users', 'regimen_fiscal')) {
                $table->string('regimen_fiscal', 5)->nullable()->default('605')->after('codigo_postal');
            }

            // 2. Laborales y Nómina
            if (!Schema::hasColumn('users', 'department')) {
                $table->string('department', 100)->nullable()->after('position');
            }
            if (!Schema::hasColumn('users', 'hire_date')) {
                $table->date('hire_date')->nullable()->after('department');
            }
            if (!Schema::hasColumn('users', 'daily_salary')) {
                $table->decimal('daily_salary', 10, 2)->nullable()->after('hire_date');
            }
            if (!Schema::hasColumn('users', 'integrated_daily_salary')) {
                $table->decimal('integrated_daily_salary', 10, 2)->nullable()->after('daily_salary');
            }
            if (!Schema::hasColumn('users', 'contract_type')) {
                $table->string('contract_type', 50)->nullable()->after('integrated_daily_salary');
            }
            if (!Schema::hasColumn('users', 'workday_type')) {
                $table->string('workday_type', 30)->nullable()->after('contract_type');
            }
            if (!Schema::hasColumn('users', 'payment_frequency')) {
                $table->string('payment_frequency', 30)->nullable()->after('workday_type');
            }
            if (!Schema::hasColumn('users', 'bank_name')) {
                $table->string('bank_name', 60)->nullable()->after('payment_frequency');
            }
            if (!Schema::hasColumn('users', 'clabe')) {
                $table->string('clabe', 18)->nullable()->after('bank_name');
            }
            if (!Schema::hasColumn('users', 'infonavit_credit')) {
                $table->string('infonavit_credit', 30)->nullable()->after('clabe');
            }
            if (!Schema::hasColumn('users', 'fonacot_credit')) {
                $table->string('fonacot_credit', 30)->nullable()->after('infonavit_credit');
            }

            // 3. Contacto y Emergencias
            if (!Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 20)->nullable()->after('email');
            }
            if (!Schema::hasColumn('users', 'address')) {
                $table->text('address')->nullable()->after('phone');
            }
            if (!Schema::hasColumn('users', 'emergency_contact_name')) {
                $table->string('emergency_contact_name', 150)->nullable()->after('address');
            }
            if (!Schema::hasColumn('users', 'emergency_contact_relationship')) {
                $table->string('emergency_contact_relationship', 50)->nullable()->after('emergency_contact_name');
            }
            if (!Schema::hasColumn('users', 'emergency_contact_phone')) {
                $table->string('emergency_contact_phone', 20)->nullable()->after('emergency_contact_relationship');
            }
            if (!Schema::hasColumn('users', 'blood_type')) {
                $table->string('blood_type', 10)->nullable()->after('emergency_contact_phone');
            }
            if (!Schema::hasColumn('users', 'allergies_notes')) {
                $table->text('allergies_notes')->nullable()->after('blood_type');
            }

            // Índice único por empresa para CURP
            if (!Schema::hasIndex('users', 'users_company_curp_unique')) {
                $table->unique(['company_id', 'curp'], 'users_company_curp_unique');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasIndex('users', 'users_company_curp_unique')) {
                $table->dropUnique('users_company_curp_unique');
            }

            $columns = [
                'curp',
                'nss_imss',
                'codigo_postal',
                'regimen_fiscal',
                'department',
                'hire_date',
                'daily_salary',
                'integrated_daily_salary',
                'contract_type',
                'workday_type',
                'payment_frequency',
                'bank_name',
                'clabe',
                'infonavit_credit',
                'fonacot_credit',
                'address',
                'emergency_contact_name',
                'emergency_contact_relationship',
                'emergency_contact_phone',
                'blood_type',
                'allergies_notes',
            ];

            foreach ($columns as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('companies', function (Blueprint $table) {
            if (Schema::hasColumn('companies', 'registro_patronal_imss')) {
                $table->dropColumn('registro_patronal_imss');
            }
        });
    }
};