<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proyecto_comunidad', function (Blueprint $table) {
            if (!Schema::hasColumn('proyecto_comunidad', 'pco_proceso_investigacion')) {
                $table->string('pco_proceso_investigacion', 150)->nullable()->after('pco_resumen');
            }
            if (!Schema::hasColumn('proyecto_comunidad', 'pco_tipo_investigacion')) {
                $table->string('pco_tipo_investigacion', 150)->nullable()->after('pco_proceso_investigacion');
            }
            if (!Schema::hasColumn('proyecto_comunidad', 'pco_enfoque_investigacion')) {
                $table->string('pco_enfoque_investigacion', 50)->nullable()->after('pco_tipo_investigacion');
            }
            if (!Schema::hasColumn('proyecto_comunidad', 'pco_metodologia_investigacion')) {
                $table->string('pco_metodologia_investigacion', 150)->nullable()->after('pco_enfoque_investigacion');
            }
            if (!Schema::hasColumn('proyecto_comunidad', 'pco_cerrado_aplazado')) {
                $table->boolean('pco_cerrado_aplazado')->default(false)->after('pco_estado_postulacion');
            }
        });

        Schema::table('usuario', function (Blueprint $table) {
            if (!Schema::hasColumn('usuario', 'usu_estado_academico')) {
                $table->string('usu_estado_academico', 30)->default('regular')->after('usu_status');
            }
            if (!Schema::hasColumn('usuario', 'usu_habilitado_avance')) {
                $table->boolean('usu_habilitado_avance')->default(false)->after('usu_estado_academico');
            }
        });
    }

    public function down(): void
    {
        Schema::table('proyecto_comunidad', function (Blueprint $table) {
            $cols = array_filter([
                'pco_proceso_investigacion',
                'pco_tipo_investigacion',
                'pco_enfoque_investigacion',
                'pco_metodologia_investigacion',
                'pco_cerrado_aplazado',
            ], fn($c) => Schema::hasColumn('proyecto_comunidad', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('usuario', function (Blueprint $table) {
            $cols = array_filter([
                'usu_estado_academico',
                'usu_habilitado_avance',
            ], fn($c) => Schema::hasColumn('usuario', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
