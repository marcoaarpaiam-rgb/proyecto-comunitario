<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('periodos_academicos')) {
            DB::statement("ALTER TABLE periodos_academicos MODIFY COLUMN tipo_semestre ENUM('Mixto', 'Impar', 'Par') NOT NULL DEFAULT 'Mixto'");
            DB::table('periodos_academicos')->where('activo', 1)->update(['tipo_semestre' => 'Mixto']);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('periodos_academicos')) {
            DB::table('periodos_academicos')->where('tipo_semestre', 'Mixto')->update(['tipo_semestre' => 'Impar']);
            DB::statement("ALTER TABLE periodos_academicos MODIFY COLUMN tipo_semestre ENUM('Impar', 'Par') NOT NULL DEFAULT 'Impar'");
        }
    }
};
