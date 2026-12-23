<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->boolean('require_geofence')->default(true)->after('radius_meters');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('allow_remote_checkin')->default(false)->after('branch_id');
        });
    }

    public function down(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->dropColumn('require_geofence');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('allow_remote_checkin');
        });
    }
};