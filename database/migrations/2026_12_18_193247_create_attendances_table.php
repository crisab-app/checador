<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->string('company_id', 36)->index();
            $table->string('branch_id', 36)->nullable()->index();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['in', 'out']);
            $table->string('method', 30)->default('kiosk_face'); // kiosk_face, kiosk_pin, mobile_gps
            $table->decimal('confidence', 5, 2)->nullable();
            $table->timestamp('checked_at')->useCurrent()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};