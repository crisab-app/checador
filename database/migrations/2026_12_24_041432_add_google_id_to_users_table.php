<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'google_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('google_id')->nullable()->unique()->after('email');
            });

            return;
        }

        $hasUniqueIndex = collect(Schema::getIndexes('users'))
            ->contains(fn (array $index): bool => in_array('google_id', $index['columns'] ?? [], true)
                && ($index['unique'] ?? false) === true
                && count($index['columns'] ?? []) === 1);

        if (!$hasUniqueIndex) {
            Schema::table('users', function (Blueprint $table) {
                $table->unique('google_id');
            });
        }
    }

    public function down(): void
    {
        // Se deja vacío para no borrar datos previos si google_id ya existía antes.
    }
};