<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name'); // Ej: Matriz Cancún, Sucursal Playa
            $table->string('address')->nullable();
            // Coordenadas exactas con precisión de ~1 cm (decimal 10,8 y 11,8)
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->unsignedInteger('geofence_radius_meters')->default(100); // Radio permitido en metros
            $table->boolean('require_geofence')->default(true); // Candado GPS a nivel sucursal
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};