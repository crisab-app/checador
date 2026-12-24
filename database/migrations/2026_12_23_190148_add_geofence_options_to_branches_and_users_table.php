<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hasRequireGeofence = Schema::hasColumn('branches', 'require_geofence');
        $hasGeofenceRadius = Schema::hasColumn('branches', 'geofence_radius_meters');

        if (!$hasRequireGeofence) {
            Schema::table('branches', function (Blueprint $table) use ($hasGeofenceRadius) {
                $col = $table->boolean('require_geofence')->default(true);
                if ($hasGeofenceRadius) {
                    $col->after('geofence_radius_meters');
                }
            });
        }

        $hasAllowRemote = Schema::hasColumn('users', 'allow_remote_checkin');
        $hasBranchId = Schema::hasColumn('users', 'branch_id');

        if (!$hasAllowRemote) {
            Schema::table('users', function (Blueprint $table) use ($hasBranchId) {
                $col = $table->boolean('allow_remote_checkin')->default(false);
                if ($hasBranchId) {
                    $col->after('branch_id');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('branches', 'require_geofence')) {
            Schema::table('branches', function (Blueprint $table) {
                $table->dropColumn('require_geofence');
            });
        }

        if (Schema::hasColumn('users', 'allow_remote_checkin')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('allow_remote_checkin');
            });
        }
    }
};