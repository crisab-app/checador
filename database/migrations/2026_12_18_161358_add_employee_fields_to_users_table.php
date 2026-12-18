<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'branch_id')) {
                $table->string('branch_id', 36)->nullable()->index()->after('company_id');
            }
            if (!Schema::hasColumn('users', 'allow_remote_checkin')) {
                $table->boolean('allow_remote_checkin')->default(false)->after('branch_id');
            }
            if (!Schema::hasColumn('users', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('allow_remote_checkin');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = array_filter(['branch_id', 'allow_remote_checkin'], fn ($col) => Schema::hasColumn('users', $col));
            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};