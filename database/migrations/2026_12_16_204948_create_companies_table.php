<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('visual_id', 20)->unique(); // Ej: EMP-0001
            $table->string('phone', 20)->nullable();
            $table->string('country', 100)->default('México');
            $table->string('timezone', 64)->default('America/Cancun');
            $table->string('billing_plan', 30)->default('trial'); // trial, basic, pro
            $table->unsignedInteger('max_employees')->default(10); // Candado de límite por plan
            $table->boolean('is_active')->default(true); // Candado maestro del Superadmin
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};