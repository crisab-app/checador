<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            if (!Schema::hasColumn('attendances', 'latitude')) {
                $table->decimal('latitude', 10, 7)->nullable()->after('confidence');
            }
            if (!Schema::hasColumn('attendances', 'longitude')) {
                $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            }
            if (!Schema::hasColumn('attendances', 'accuracy_meters')) {
                $table->float('accuracy_meters')->nullable()->after('longitude');
            }
            if (!Schema::hasColumn('attendances', 'distance_meters')) {
                $table->unsignedInteger('distance_meters')->nullable()->after('accuracy_meters');
            }
            if (!Schema::hasColumn('attendances', 'is_within_geofence')) {
                $table->boolean('is_within_geofence')->nullable()->after('distance_meters');
            }
            if (!Schema::hasColumn('attendances', 'is_remote')) {
                $table->boolean('is_remote')->default(false)->after('is_within_geofence');
            }
            if (!Schema::hasColumn('attendances', 'notes')) {
                $table->string('notes', 255)->nullable()->after('is_remote');
            }
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $columns = [
                'latitude',
                'longitude',
                'accuracy_meters',
                'distance_meters',
                'is_within_geofence',
                'is_remote',
                'notes',
            ];

            foreach ($columns as $col) {
                if (Schema::hasColumn('attendances', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};