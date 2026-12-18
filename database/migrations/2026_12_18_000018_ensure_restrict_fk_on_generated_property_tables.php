<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $database = DB::getDatabaseName();

        foreach (['tenants', 'tenancies'] as $tableName) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'property_id')) {
                continue;
            }

            $constraints = DB::select(
                "SELECT rc.CONSTRAINT_NAME, rc.DELETE_RULE
                 FROM information_schema.REFERENTIAL_CONSTRAINTS rc
                 INNER JOIN information_schema.KEY_COLUMN_USAGE kcu
                   ON kcu.CONSTRAINT_SCHEMA = rc.CONSTRAINT_SCHEMA
                  AND kcu.TABLE_NAME = rc.TABLE_NAME
                  AND kcu.CONSTRAINT_NAME = rc.CONSTRAINT_NAME
                 WHERE rc.CONSTRAINT_SCHEMA = ?
                   AND rc.TABLE_NAME = ?
                   AND kcu.COLUMN_NAME = 'property_id'
                   AND rc.REFERENCED_TABLE_NAME = 'properties'",
                [$database, $tableName]
            );

            $needsUpdate = empty($constraints);
            foreach ($constraints as $constraint) {
                if (strtoupper((string) $constraint->DELETE_RULE) !== 'RESTRICT') {
                    $needsUpdate = true;
                    Schema::table($tableName, function (Blueprint $table) use ($constraint) {
                        $table->dropForeign($constraint->CONSTRAINT_NAME);
                    });
                }
            }

            if ($needsUpdate) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->foreign('property_id')
                        ->references('id')
                        ->on('properties')
                        ->restrictOnDelete();
                });
            }
        }
    }

    public function down(): void
    {
        // Intentionally kept on RESTRICT because ON DELETE SET NULL on a base column
        // of stored generated column active_property_id triggers MySQL/MariaDB error #1901.
    }
};
