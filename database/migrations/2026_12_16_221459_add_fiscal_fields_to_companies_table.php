<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('rfc', 13)->nullable()->after('name');
            $table->string('legal_name')->nullable()->after('rfc');
            $table->string('capital_regime')->nullable()->after('legal_name');
            $table->string('tax_regime')->nullable()->after('capital_regime');
            $table->string('postal_code', 10)->nullable()->after('tax_regime');
            $table->text('fiscal_address')->nullable()->after('postal_code');
            $table->string('id_cif', 30)->nullable()->after('fiscal_address');
            $table->string('cfdi_use', 10)->default('G03')->after('id_cif');
            $table->string('csf_path')->nullable()->after('cfdi_use');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn([
                'rfc', 'legal_name', 'capital_regime', 'tax_regime',
                'postal_code', 'fiscal_address', 'id_cif', 'cfdi_use', 'csf_path'
            ]);
        });
    }
};