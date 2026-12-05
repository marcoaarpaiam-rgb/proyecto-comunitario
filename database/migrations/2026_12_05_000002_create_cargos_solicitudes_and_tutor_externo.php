<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('catalogo_cargo_comunitario')) {
            Schema::create('catalogo_cargo_comunitario', function (Blueprint $table) {
                $table->id('ccc_id');
                $table->string('ccc_nombre', 120);
                $table->boolean('ccc_status')->default(true);
                $table->timestamp('ccc_created_at')->useCurrent();
                $table->timestamp('ccc_updated_at')->useCurrent()->useCurrentOnUpdate();
                $table->unsignedBigInteger('ccc_id_usu_created')->nullable();
            });

            DB::table('catalogo_cargo_comunitario')->insert([
                ['ccc_nombre' => 'Vocero Principal', 'ccc_status' => true],
                ['ccc_nombre' => 'Vocero de Finanzas', 'ccc_status' => true],
                ['ccc_nombre' => 'Vocero de Contraloría Social', 'ccc_status' => true],
                ['ccc_nombre' => 'Presidente(a) de Consejo Comunal', 'ccc_status' => true],
                ['ccc_nombre' => 'Director(a) / Coordinador(a) de Institución', 'ccc_status' => true],
                ['ccc_nombre' => 'Secretario(a)', 'ccc_status' => true],
                ['ccc_nombre' => 'Jefe(a) de Comunidad', 'ccc_status' => true],
                ['ccc_nombre' => 'Representante Legal', 'ccc_status' => true],
                ['ccc_nombre' => 'Coordinador(a) de Proyectos', 'ccc_status' => true],
                ['ccc_nombre' => 'Enlace Comunitario', 'ccc_status' => true],
            ]);
        }

        if (!Schema::hasTable('solicitud_catalogo')) {
            Schema::create('solicitud_catalogo', function (Blueprint $table) {
                $table->id('sol_id');
                $table->string('sol_tipo', 30); // 'comunidad' | 'cargo'
                $table->string('sol_nombre', 150);
                $table->string('sol_ubicacion', 255)->nullable();
                $table->unsignedBigInteger('sol_id_tor')->nullable();
                $table->string('sol_estado', 30)->default('pendiente'); // 'pendiente' | 'aprobada' | 'rechazada'
                $table->string('sol_observacion_revision', 255)->nullable();
                $table->unsignedBigInteger('sol_id_equ')->nullable();
                $table->unsignedBigInteger('sol_id_usu_solicitante');
                $table->unsignedBigInteger('sol_id_usu_revisor')->nullable();
                $table->timestamp('sol_created_at')->useCurrent();
                $table->timestamp('sol_updated_at')->useCurrent()->useCurrentOnUpdate();
            });
        }

        Schema::table('usuario', function (Blueprint $table) {
            if (!Schema::hasColumn('usuario', 'usu_rif')) {
                $table->string('usu_rif', 30)->nullable()->after('usu_cedula');
            }
            if (!Schema::hasColumn('usuario', 'usu_formacion_profesional')) {
                $table->string('usu_formacion_profesional', 150)->nullable()->after('usu_telefono');
            }
            if (!Schema::hasColumn('usuario', 'usu_es_tutor_externo')) {
                $table->boolean('usu_es_tutor_externo')->default(false)->after('usu_formacion_profesional');
            }
        });

        Schema::table('tutor', function (Blueprint $table) {
            if (!Schema::hasColumn('tutor', 'tut_es_externo')) {
                $table->boolean('tut_es_externo')->default(false)->after('tut_id_usu');
            }
            if (!Schema::hasColumn('tutor', 'tut_formacion_especialidad')) {
                $table->string('tut_formacion_especialidad', 150)->nullable()->after('tut_es_externo');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitud_catalogo');
        Schema::dropIfExists('catalogo_cargo_comunitario');

        Schema::table('usuario', function (Blueprint $table) {
            $cols = array_filter(['usu_rif', 'usu_formacion_profesional', 'usu_es_tutor_externo'], fn($c) => Schema::hasColumn('usuario', $c));
            if ($cols) $table->dropColumn($cols);
        });

        Schema::table('tutor', function (Blueprint $table) {
            $cols = array_filter(['tut_es_externo', 'tut_formacion_especialidad'], fn($c) => Schema::hasColumn('tutor', $c));
            if ($cols) $table->dropColumn($cols);
        });
    }
};
