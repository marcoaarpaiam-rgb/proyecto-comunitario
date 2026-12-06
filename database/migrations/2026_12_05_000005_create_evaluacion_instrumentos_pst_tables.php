<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('evaluacion_instrumento_respuestas')) {
            Schema::create('evaluacion_instrumento_respuestas', function (Blueprint $table) {
                $table->id('einst_id');
                $table->unsignedBigInteger('einst_id_proyecto');
                $table->unsignedBigInteger('einst_id_equipo');
                $table->unsignedBigInteger('einst_id_recorrido')->nullable();
                $table->tinyInteger('einst_trayecto')->default(1);
                $table->string('einst_actor', 40); // comunidad, jurado, docente_proyecto, estudiante
                $table->string('einst_codigo_instrumento', 80); // ej: comunidad_pst2, jurado_pst4, docente_informe_pst2, autoevaluacion
                $table->unsignedBigInteger('einst_id_evaluador_usu')->nullable();
                $table->string('einst_nombre_evaluador', 150);
                $table->string('einst_cedula_evaluador', 50)->nullable();
                $table->string('einst_cargo_institucion', 150)->nullable();
                $table->boolean('einst_es_transcripcion_fisica')->default(false);
                $table->string('einst_token_usado', 64)->nullable();
                $table->json('einst_respuestas_grupales')->nullable();
                $table->decimal('einst_subtotal_grupal', 6, 2)->default(0);
                $table->json('einst_respuestas_individuales')->nullable();
                $table->text('einst_observaciones')->nullable();
                $table->date('einst_fecha_evaluacion')->nullable();
                $table->boolean('einst_cerrado')->default(false);
                $table->timestamps();

                $table->foreign('einst_id_proyecto')->references('pco_id')->on('proyecto_comunidad')->onDelete('cascade');
                $table->foreign('einst_id_equipo')->references('equ_id')->on('equipo')->onDelete('cascade');
                $table->index(['einst_id_proyecto', 'einst_actor', 'einst_codigo_instrumento'], 'idx_einst_proy_actor_cod');
            });
        }

        if (Schema::hasTable('actas_finales_trayecto')) {
            Schema::table('actas_finales_trayecto', function (Blueprint $table) {
                if (!Schema::hasColumn('actas_finales_trayecto', 'ciudad_acta')) {
                    $table->string('ciudad_acta', 100)->nullable()->default('Acarigua')->after('fecha_cierre');
                }
                if (!Schema::hasColumn('actas_finales_trayecto', 'hora_acta')) {
                    $table->string('hora_acta', 30)->nullable()->after('ciudad_acta');
                }
                if (!Schema::hasColumn('actas_finales_trayecto', 'titulo_optar')) {
                    $table->string('titulo_optar', 180)->nullable()->after('hora_acta');
                }
                if (!Schema::hasColumn('actas_finales_trayecto', 'certificacion_optar')) {
                    $table->string('certificacion_optar', 180)->nullable()->after('titulo_optar');
                }
                if (!Schema::hasColumn('actas_finales_trayecto', 'continua_trayecto')) {
                    $table->boolean('continua_trayecto')->nullable()->after('certificacion_optar');
                }
                if (!Schema::hasColumn('actas_finales_trayecto', 'jurado_institucional_nombre')) {
                    $table->string('jurado_institucional_nombre', 150)->nullable()->after('continua_trayecto');
                }
                if (!Schema::hasColumn('actas_finales_trayecto', 'jurado_institucional_cedula')) {
                    $table->string('jurado_institucional_cedula', 50)->nullable()->after('jurado_institucional_nombre');
                }
                if (!Schema::hasColumn('actas_finales_trayecto', 'vocero_comunidad_nombre')) {
                    $table->string('vocero_comunidad_nombre', 150)->nullable()->after('jurado_institucional_cedula');
                }
                if (!Schema::hasColumn('actas_finales_trayecto', 'vocero_comunidad_cedula')) {
                    $table->string('vocero_comunidad_cedula', 50)->nullable()->after('vocero_comunidad_nombre');
                }
                if (!Schema::hasColumn('actas_finales_trayecto', 'resultados_individuales')) {
                    $table->json('resultados_individuales')->nullable()->after('vocero_comunidad_cedula');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('actas_finales_trayecto')) {
            Schema::table('actas_finales_trayecto', function (Blueprint $table) {
                $cols = [
                    'ciudad_acta', 'hora_acta', 'titulo_optar', 'certificacion_optar',
                    'continua_trayecto', 'jurado_institucional_nombre', 'jurado_institucional_cedula',
                    'vocero_comunidad_nombre', 'vocero_comunidad_cedula', 'resultados_individuales',
                ];
                foreach ($cols as $c) {
                    if (Schema::hasColumn('actas_finales_trayecto', $c)) {
                        $table->dropColumn($c);
                    }
                }
            });
        }

        Schema::dropIfExists('evaluacion_instrumento_respuestas');
    }
};
