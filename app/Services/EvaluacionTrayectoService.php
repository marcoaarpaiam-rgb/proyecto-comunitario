<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EvaluacionTrayectoService
{
    /**
     * Inicializa el recorrido de evaluación semestral para un proyecto (Semestre 1 y Semestre 2).
     */
    public function inicializarRecorridoProyecto(int $id_proyecto, int $id_equipo, int $id_trayecto): void
    {
        DB::transaction(function () use ($id_proyecto, $id_equipo, $id_trayecto) {
            // Asegurar PIN de defensa de 6 dígitos
            $pin = DB::table('proyecto_comunidad')->where('pco_id', $id_proyecto)->value('pin_defensa');
            if (empty($pin)) {
                $pin = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
                DB::table('proyecto_comunidad')->where('pco_id', $id_proyecto)->update(['pin_defensa' => $pin]);
            }

            $semestre1 = DB::table('recorrido_evaluacion_semestral')
                ->where('id_proyecto', $id_proyecto)
                ->where('semestre', 'Semestre 1')
                ->first();

            if (!$semestre1) {
                DB::table('recorrido_evaluacion_semestral')->insert([
                    'id_proyecto'       => $id_proyecto,
                    'id_equipo'         => $id_equipo,
                    'id_trayecto'       => $id_trayecto,
                    'semestre'          => 'Semestre 1',
                    'pin_defensa'       => $pin,
                    'peso_en_trayecto'  => 40.00,
                    'estado_semestre'   => 'En Curso',
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ]);
            } else if (empty($semestre1->pin_defensa)) {
                DB::table('recorrido_evaluacion_semestral')->where('id_recorrido', $semestre1->id_recorrido)->update(['pin_defensa' => $pin]);
            }

            $semestre2 = DB::table('recorrido_evaluacion_semestral')
                ->where('id_proyecto', $id_proyecto)
                ->where('semestre', 'Semestre 2')
                ->first();

            if (!$semestre2) {
                DB::table('recorrido_evaluacion_semestral')->insert([
                    'id_proyecto'       => $id_proyecto,
                    'id_equipo'         => $id_equipo,
                    'id_trayecto'       => $id_trayecto,
                    'semestre'          => 'Semestre 2',
                    'pin_defensa'       => $pin,
                    'peso_en_trayecto'  => 60.00,
                    'estado_semestre'   => 'En Curso',
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ]);
            } else if (empty($semestre2->pin_defensa)) {
                DB::table('recorrido_evaluacion_semestral')->where('id_recorrido', $semestre2->id_recorrido)->update(['pin_defensa' => $pin]);
            }
        });
    }

    /**
     * Genera o regenera un PIN de defensa de 6 dígitos para el proyecto.
     */
    public function generarPinDefensa(int $id_proyecto): string
    {
        $pin = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        DB::table('proyecto_comunidad')->where('pco_id', $id_proyecto)->update(['pin_defensa' => $pin]);
        DB::table('recorrido_evaluacion_semestral')->where('id_proyecto', $id_proyecto)->update(['pin_defensa' => $pin]);
        return $pin;
    }

    /**
     * Valida el acceso público de un invitado (Comunidad o Jurado) mediante Cédula + PIN.
     */
    public function validarAccesoInvitado(string $pin, string $cedula, string $tipo): ?object
    {
        $pin = trim($pin);
        $cedula = trim(preg_replace('/[^0-9]/', '', $cedula));

        $proyecto = DB::table('proyecto_comunidad as p')
            ->join('equipo as e', 'e.equ_id', '=', 'p.pco_id_equ')
            ->leftJoin('trayecto as t', 't.tra_id', '=', 'e.equ_id_tra')
            ->leftJoin('seccion as s', 's.sec_id', '=', 'e.equ_id_sec')
            ->leftJoin('comunidad as c', 'c.com_id', '=', 'p.pco_id_com')
            ->where('p.pin_defensa', $pin)
            ->select([
                'p.pco_id as id_proyecto',
                'p.pco_resumen as resumen',
                'p.pco_id_com',
                'p.pin_defensa',
                'e.equ_id as id_equipo',
                'e.equ_codigo as codigo_equipo',
                'e.equ_titulo as titulo_proyecto',
                'e.equ_id_tra as id_trayecto',
                't.tra_nombre as trayecto_nombre',
                's.sec_codigo as seccion_codigo',
                'c.com_nombre as comunidad_nombre',
            ])
            ->first();

        if (!$proyecto) {
            return null;
        }

        // Obtener el recorrido del Semestre 2 (defensa/socialización final) o Semestre 1
        $recorrido = DB::table('recorrido_evaluacion_semestral')
            ->where('id_proyecto', $proyecto->id_proyecto)
            ->orderBy('semestre', 'desc')
            ->first();

        if (!$recorrido) {
            $this->inicializarRecorridoProyecto((int)$proyecto->id_proyecto, (int)$proyecto->id_equipo, (int)$proyecto->id_trayecto);
            $recorrido = DB::table('recorrido_evaluacion_semestral')
                ->where('id_proyecto', $proyecto->id_proyecto)
                ->orderBy('semestre', 'desc')
                ->first();
        }

        if ($tipo === 'comunidad') {
            // Verificar contra el ResponsableComunidad registrado para esta comunidad
            $responsable = DB::table('responsable_comunidad as rc')
                ->join('usuario as u', 'u.usu_id', '=', 'rc.rco_id_usu')
                ->where('rc.rco_id_com', $proyecto->pco_id_com)
                ->where('rc.rco_status', true)
                ->where(function ($q) use ($cedula) {
                    $q->where('u.usu_cedula', $cedula)
                      ->orWhere('u.usu_cedula', 'like', "%{$cedula}%");
                })
                ->select('u.*', 'rc.rco_id', 'rc.rco_id_com')
                ->first();

            // Si no está registrado formalmente en responsable_comunidad, buscar cualquier usuario de la comunidad con esa cédula
            if (!$responsable) {
                $responsable = DB::table('usuario')
                    ->where('usu_cedula', $cedula)
                    ->where('usu_status', true)
                    ->first();
            }

            if (!$responsable) {
                return null;
            }

            return (object) [
                'valido'     => true,
                'rol'        => 'comunidad',
                'proyecto'   => $proyecto,
                'recorrido'  => $recorrido,
                'evaluador'  => $responsable,
                'nombre'     => "{$responsable->usu_primer_nombre} {$responsable->usu_primer_apellido}",
                'cedula'     => $responsable->usu_cedula,
            ];
        }

        if ($tipo === 'jurado') {
            // Verificar profesor con esa cédula
            $profesor = DB::table('usuario as u')
                ->join('usuario_rol as ur', 'ur.uro_id_usu', '=', 'u.usu_id')
                ->join('rol as r', 'r.rol_id', '=', 'ur.uro_id_rol')
                ->where('r.rol_nombre', 'profesor_proyecto')
                ->where('u.usu_status', true)
                ->where(function ($q) use ($cedula) {
                    $q->where('u.usu_cedula', $cedula)
                      ->orWhere('u.usu_cedula', 'like', "%{$cedula}%");
                })
                ->select('u.*')
                ->first();

            if (!$profesor) {
                return null;
            }

            return (object) [
                'valido'     => true,
                'rol'        => 'jurado',
                'proyecto'   => $proyecto,
                'recorrido'  => $recorrido,
                'evaluador'  => $profesor,
                'nombre'     => "Prof. {$profesor->usu_primer_nombre} {$profesor->usu_primer_apellido}",
                'cedula'     => $profesor->usu_cedula,
            ];
        }

        return null;
    }

    /**
     * Registra o actualiza una evaluación emitida con sus detalles de rúbrica.
     */
    public function registrarEvaluacion(array $datos, array $detallesCriterios): int
    {
        return DB::transaction(function () use ($datos, $detallesCriterios) {
            // Calcular subtotal cuantitativo a partir de los criterios evaluados
            $subtotalCuantitativo = 0;
            foreach ($detallesCriterios as $id_criterio => $calificacion) {
                $subtotalCuantitativo += (float) $calificacion;
            }
            $subtotalCuantitativo = min(20.00, max(0.00, round($subtotalCuantitativo, 2)));

            // Estandarizar alias: si es 'tutor' o 'docente_proyecto'
            $rol = $datos['rol_evaluador'];

            // Si ya existe una evaluación previa para este recorrido, proyecto y rol
            $queryExistente = DB::table('evaluaciones_emitidas')
                ->where('id_recorrido', $datos['id_recorrido'])
                ->where('id_proyecto', $datos['id_proyecto'])
                ->where(function ($q) use ($rol) {
                    if (in_array($rol, ['docente_proyecto', 'tutor'])) {
                        $q->whereIn('rol_evaluador', ['docente_proyecto', 'tutor']);
                    } else {
                        $q->where('rol_evaluador', $rol);
                    }
                });

            if (!empty($datos['id_profesor'])) {
                $queryExistente->where('id_profesor', $datos['id_profesor']);
            }
            if (!empty($datos['id_estudiante'])) {
                $queryExistente->where('id_estudiante', $datos['id_estudiante']);
            }

            $evalExistente = $queryExistente->first();

            if ($evalExistente) {
                $id_evaluacion = $evalExistente->id_evaluacion;
                DB::table('evaluaciones_emitidas')
                    ->where('id_evaluacion', $id_evaluacion)
                    ->update([
                        'subtotal_cuantitativo'   => $subtotalCuantitativo,
                        'observacion_cualitativa' => $datos['observacion_cualitativa'],
                        'nivel_logro_cualitativo' => $datos['nivel_logro_cualitativo'],
                        'estado'                  => $datos['estado'] ?? 'consolidado',
                        'updated_at'              => now(),
                    ]);

                // Eliminar detalles anteriores para reinsertar actualizados
                DB::table('evaluacion_detalles')->where('id_evaluacion', $id_evaluacion)->delete();
            } else {
                $id_evaluacion = DB::table('evaluaciones_emitidas')->insertGetId([
                    'id_recorrido'            => $datos['id_recorrido'],
                    'id_proyecto'             => $datos['id_proyecto'],
                    'id_profesor'             => $datos['id_profesor'] ?? null,
                    'id_estudiante'           => $datos['id_estudiante'] ?? null,
                    'rol_evaluador'           => $rol,
                    'subtotal_cuantitativo'   => $subtotalCuantitativo,
                    'observacion_cualitativa' => $datos['observacion_cualitativa'],
                    'nivel_logro_cualitativo' => $datos['nivel_logro_cualitativo'],
                    'estado'                  => $datos['estado'] ?? 'consolidado',
                    'created_at'              => now(),
                    'updated_at'              => now(),
                ]);
            }

            // Insertar calificaciones por cada criterio
            foreach ($detallesCriterios as $id_criterio => $calificacion) {
                DB::table('evaluacion_detalles')->insert([
                    'id_evaluacion'         => $id_evaluacion,
                    'id_criterio'           => $id_criterio,
                    'calificacion_obtenida' => min(20.00, max(0.00, round((float) $calificacion, 2))),
                ]);
            }

            // Actualizar el estado del recorrido y ejecutar cálculo si corresponde
            $this->calcularConsolidadoSemestre((int) $datos['id_recorrido']);

            return $id_evaluacion;
        });
    }

    /**
     * Calcula la nota del semestre con las ponderaciones oficiales de la UPTP:
     * - Semestre 1: Docente (60%) + Comunidad (40%)
     * - Semestre 2: Docente de Proyecto (40%) + Jurado (30%) + Comunidad (20%) + Estudiante (10%) = 100%
     */
    public function calcularConsolidadoSemestre(int $id_recorrido): ?array
    {
        return DB::transaction(function () use ($id_recorrido) {
            $recorrido = DB::table('recorrido_evaluacion_semestral')
                ->where('id_recorrido', $id_recorrido)
                ->first();

            if (!$recorrido) {
                return null;
            }

            $evaluaciones = DB::table('evaluaciones_emitidas')
                ->where('id_recorrido', $id_recorrido)
                ->where('estado', 'consolidado')
                ->get();

            $evalDocente = $evaluaciones->first(fn($e) => in_array($e->rol_evaluador, ['docente_proyecto', 'tutor']));
            $evalComunidad = $evaluaciones->firstWhere('rol_evaluador', 'comunidad');
            $evalJurados = $evaluaciones->where('rol_evaluador', 'jurado');
            $evalEstudiante = $evaluaciones->firstWhere('rol_evaluador', 'estudiante');

            $notaDocente = $evalDocente ? (float) $evalDocente->subtotal_cuantitativo : null;
            $notaComunidad = $evalComunidad ? (float) $evalComunidad->subtotal_cuantitativo : null;
            $notaEstudiante = $evalEstudiante ? (float) $evalEstudiante->subtotal_cuantitativo : null;
            $notaJurado = null;

            if ($evalJurados->isNotEmpty()) {
                $notaJurado = round($evalJurados->avg('subtotal_cuantitativo'), 2);
            }

            $updateData = [
                'nota_tutor'      => $notaDocente,
                'nota_docente'    => $notaDocente,
                'nota_comunidad'  => $notaComunidad,
                'nota_jurado'     => $notaJurado,
                'nota_estudiante' => $notaEstudiante,
                'updated_at'      => now(),
            ];

            $sintesis = [];
            if ($evalDocente) {
                $sintesis[] = "DOCENTE DE PROYECTO ({$evalDocente->nivel_logro_cualitativo}): {$evalDocente->observacion_cualitativa}";
            }
            if ($evalComunidad) {
                $sintesis[] = "COMUNIDAD ({$evalComunidad->nivel_logro_cualitativo}): {$evalComunidad->observacion_cualitativa}";
            }
            foreach ($evalJurados as $idx => $j) {
                $numJ = $idx + 1;
                $sintesis[] = "JURADO #{$numJ} ({$j->nivel_logro_cualitativo}): {$j->observacion_cualitativa}";
            }
            if ($evalEstudiante) {
                $sintesis[] = "AUTOEVALUACIÓN ESTUDIANTIL ({$evalEstudiante->nivel_logro_cualitativo}): {$evalEstudiante->observacion_cualitativa}";
            }

            // Regla Semestre 1 (40% del Trayecto): Docente (60%) y Comunidad (40%)
            if ($recorrido->semestre === 'Semestre 1') {
                if ($notaDocente !== null && $notaComunidad !== null) {
                    $notaSemestre1 = round(($notaDocente * 0.60) + ($notaComunidad * 0.40), 2);
                    $updateData['nota_cuantitativa_semestre'] = $notaSemestre1;
                    $updateData['valoracion_cualitativa_semestre'] = implode("\n\n", $sintesis);
                    $updateData['estado_semestre'] = 'Culminado';
                } elseif ($notaDocente !== null || $notaComunidad !== null) {
                    $updateData['estado_semestre'] = 'En Evaluacion';
                }
            }

            // Regla Semestre 2: Oficial UPTP (4 Actores: Docente 40%, Jurado 30%, Comunidad 20%, Estudiante 10%)
            if ($recorrido->semestre === 'Semestre 2') {
                // Si están los 4 actores oficiales
                if ($notaDocente !== null && $notaJurado !== null && $notaComunidad !== null && $notaEstudiante !== null) {
                    $notaSemestre2 = round(
                        ($notaDocente * 0.40) +
                        ($notaJurado * 0.30) +
                        ($notaComunidad * 0.20) +
                        ($notaEstudiante * 0.10),
                        2
                    );
                    $updateData['nota_cuantitativa_semestre'] = $notaSemestre2;
                    $updateData['valoracion_cualitativa_semestre'] = implode("\n\n", $sintesis);
                    $updateData['estado_semestre'] = 'Culminado';
                } elseif ($notaDocente !== null && $notaJurado !== null && $notaComunidad !== null) {
                    // Fallback transitorio si estudiante no ha emitido aún (recalcula con proporciones base)
                    $notaSemestre2 = round(($notaDocente * 0.40) + ($notaJurado * 0.35) + ($notaComunidad * 0.25), 2);
                    $updateData['nota_cuantitativa_semestre'] = $notaSemestre2;
                    $updateData['valoracion_cualitativa_semestre'] = implode("\n\n", $sintesis);
                    $updateData['estado_semestre'] = 'En Evaluacion';
                } elseif ($notaDocente !== null || $notaComunidad !== null || $notaJurado !== null || $notaEstudiante !== null) {
                    $updateData['estado_semestre'] = 'En Evaluacion';
                }
            }

            DB::table('recorrido_evaluacion_semestral')
                ->where('id_recorrido', $id_recorrido)
                ->update($updateData);

            // Verificar si ambos semestres están culminados para cerrar automáticamente el trayecto
            $this->verificarCierreTrayecto((int) $recorrido->id_proyecto, (int) $recorrido->id_equipo);

            return $updateData;
        });
    }

    /**
     * Verifica si Semestre 1 y Semestre 2 están culminados para generar o actualizar el acta final.
     */
    public function verificarCierreTrayecto(int $id_proyecto, int $id_equipo): ?array
    {
        $semestre1 = DB::table('recorrido_evaluacion_semestral')
            ->where('id_proyecto', $id_proyecto)
            ->where('semestre', 'Semestre 1')
            ->first();

        $semestre2 = DB::table('recorrido_evaluacion_semestral')
            ->where('id_proyecto', $id_proyecto)
            ->where('semestre', 'Semestre 2')
            ->first();

        $trayecto = (int) ($semestre2?->id_trayecto ?? $semestre1?->id_trayecto ?? 1);
        $actoresStatus = app(InstrumentosPstService::class)->verificarActoresRequeridos($id_proyecto, $id_equipo, $trayecto);

        if (
            $semestre1 && $semestre2 &&
            $semestre1->estado_semestre === 'Culminado' &&
            $semestre2->estado_semestre === 'Culminado' &&
            $actoresStatus['todos_completos']
        ) {
            return $this->cerrarTrayectoYGenerarActa($id_proyecto, $id_equipo, (float) $semestre1->nota_cuantitativa_semestre, (float) $semestre2->nota_cuantitativa_semestre);
        }

        return null;
    }

    /**
     * Registra un instrumento oficial del PDF (evaluación directa o transcripción física),
     * sincroniza tablas de calificaciones individuales y recalcula el consolidado al 100%.
     */
    public function guardarInstrumentoOficial(array $datos): array
    {
        return DB::transaction(function () use ($datos) {
            $idProyecto = (int) $datos['id_proyecto'];
            $idEquipo   = (int) $datos['id_equipo'];
            $trayecto   = max(1, min(4, (int) $datos['trayecto']));
            $actor      = $datos['actor'];
            $codigo     = $datos['codigo_instrumento'];

            $instSvc = app(InstrumentosPstService::class);
            $plantilla = $instSvc->obtenerPlantilla($trayecto, $actor, $codigo);
            if (!$plantilla) {
                throw new \InvalidArgumentException("Plantilla oficial no encontrada para trayecto {$trayecto}, actor {$actor}, código {$codigo}.");
            }

            // Bloqueo inmutable si el Acta Final ya fue cerrada
            if (\App\Models\Equipo::estaCerradoPorActaId($idEquipo)) {
                throw new \RuntimeException('El proyecto tiene el Acta Final cerrada (Aprobado o Aplazado) y se encuentra en modo solo lectura.');
            }

            // Recorrido Semestre 2 (o Semestre 1 si aplica)
            $recorrido = !empty($datos['id_recorrido'])
                ? DB::table('recorrido_evaluacion_semestral')->where('id_recorrido', $datos['id_recorrido'])->first()
                : DB::table('recorrido_evaluacion_semestral')->where('id_proyecto', $idProyecto)->orderByDesc('semestre')->first();

            if (!$recorrido) {
                $this->inicializarRecorridoProyecto($idProyecto, $idEquipo, $trayecto);
                $recorrido = DB::table('recorrido_evaluacion_semestral')->where('id_proyecto', $idProyecto)->orderByDesc('semestre')->first();
            }

            // 1. Calcular subtotal grupal a partir de las secciones grupales de la plantilla
            $respGrupalesIn = $datos['respuestas_grupales'] ?? [];
            $respGrupalesClean = [];
            $subtotalGrupal = 0.0;

            foreach ($plantilla['secciones_grupales'] ?? [] as $sec) {
                foreach ($sec['items'] as $item) {
                    $codItem = $item['codigo'];
                    $maxItem = (float) $item['max'];
                    $val = isset($respGrupalesIn[$codItem]) ? (float) $respGrupalesIn[$codItem] : 0.0;
                    $val = round(min($maxItem, max(0.0, $val)), 2);
                    $respGrupalesClean[$codItem] = $val;
                    $subtotalGrupal += $val;
                }
            }
            $maxGrupal = (float) ($plantilla['puntaje_max_grupal'] ?? 0);
            if ($maxGrupal > 0) {
                $subtotalGrupal = round(min($maxGrupal, $subtotalGrupal), 2);
            }

            // 2. Calcular subtotales individuales por estudiante
            $respIndivIn = $datos['respuestas_individuales'] ?? [];
            $respIndivClean = [];
            $maxIndiv = (float) ($plantilla['puntaje_max_individual'] ?? 0);
            $maxTotal = (float) ($plantilla['puntaje_max_total'] ?? ($maxGrupal + $maxIndiv));
            $esAuto = (bool) ($plantilla['es_autoevaluacion'] ?? false);

            $integrantes = DB::table('equipo_integrante as ei')
                ->join('usuario as u', 'u.usu_id', '=', 'ei.ein_id_usu')
                ->where('ei.ein_id_equ', $idEquipo)
                ->where('ei.ein_status', true)
                ->select('u.usu_id')
                ->get();

            $notasEscala20 = [];
            foreach ($integrantes as $est) {
                $uid = (string) $est->usu_id;
                $estIn = $respIndivIn[$uid] ?? ($respIndivIn[$est->usu_id] ?? null);

                // Si es autoevaluación individual, solo guardar los estudiantes incluidos en el payload (o todos si vienen todos)
                if ($esAuto && $estIn === null && !empty($respIndivIn)) {
                    continue;
                }

                $itemsEst = [];
                $subInd = 0.0;

                if (!empty($plantilla['seccion_individual']['items'])) {
                    $srcItems = is_array($estIn) ? ($estIn['items'] ?? $estIn) : [];
                    foreach ($plantilla['seccion_individual']['items'] as $item) {
                        $codItem = $item['codigo'];
                        $maxItem = (float) $item['max'];
                        $val = isset($srcItems[$codItem]) ? (float) $srcItems[$codItem] : 0.0;
                        $val = round(min($maxItem, max(0.0, $val)), 2);
                        $itemsEst[$codItem] = $val;
                        $subInd += $val;
                    }
                    $subInd = $maxIndiv > 0 ? round(min($maxIndiv, $subInd), 2) : round($subInd, 2);
                }

                $totalPlanilla = round($subtotalGrupal + $subInd, 2);
                $nota20 = $maxTotal > 0 ? round(min(20.0, ($totalPlanilla / $maxTotal) * 20.0), 2) : 0.0;

                // En caso de instrumento puramente grupal sin sección individual (ej. Informe Técnico)
                if (empty($plantilla['seccion_individual']['items']) && $maxGrupal > 0) {
                    $totalPlanilla = $subtotalGrupal;
                    $nota20 = round(min(20.0, ($subtotalGrupal / $maxGrupal) * 20.0), 2);
                }

                $obsEst = is_array($estIn) ? trim((string) ($estIn['observacion'] ?? '')) : '';

                $respIndivClean[$uid] = [
                    'items'                => $itemsEst,
                    'subtotal_individual'  => $subInd,
                    'total_escala_planilla'=> $totalPlanilla,
                    'nota_escala_20'       => $nota20,
                    'observacion'          => $obsEst,
                ];
                $notasEscala20[(int) $uid] = $nota20;
            }

            $idEvaluadorUsu = !empty($datos['id_evaluador_usu']) ? (int) $datos['id_evaluador_usu'] : (auth()->id() ?: null);
            $cedulaEval = trim((string) ($datos['cedula_evaluador'] ?? ''));

            // Buscar registro previo para actualizar (en autoevaluación por evaluador/cédula, en otros por proyecto+codigo+cédula)
            $queryPrev = DB::table('evaluacion_instrumento_respuestas')
                ->where('einst_id_proyecto', $idProyecto)
                ->where('einst_actor', $actor)
                ->where('einst_codigo_instrumento', $codigo);

            if ($esAuto && !empty($respIndivClean)) {
                $primerUid = array_key_first($respIndivClean);
                // Preservar respuestas de otros integrantes si es autoevaluación individual por estudiante
                $prevAuto = $queryPrev->first();
                if ($prevAuto && $prevAuto->einst_respuestas_individuales) {
                    $prevMap = json_decode($prevAuto->einst_respuestas_individuales, true) ?: [];
                    $respIndivClean = array_replace($prevMap, $respIndivClean);
                }
            } elseif ($cedulaEval !== '' && in_array($actor, ['jurado', 'comunidad'], true)) {
                $queryPrev->where('einst_cedula_evaluador', $cedulaEval);
            }

            $prev = $queryPrev->first();

            $row = [
                'einst_id_proyecto'           => $idProyecto,
                'einst_id_equipo'             => $idEquipo,
                'einst_id_recorrido'          => $recorrido?->id_recorrido,
                'einst_trayecto'              => $trayecto,
                'einst_actor'                 => $actor,
                'einst_codigo_instrumento'    => $codigo,
                'einst_id_evaluador_usu'      => $idEvaluadorUsu,
                'einst_nombre_evaluador'      => trim((string) ($datos['nombre_evaluador'] ?? 'Evaluador Oficial')),
                'einst_cedula_evaluador'      => $cedulaEval ?: null,
                'einst_cargo_institucion'     => trim((string) ($datos['cargo_institucion'] ?? '')),
                'einst_es_transcripcion_fisica'=> (bool) ($datos['es_transcripcion_fisica'] ?? false),
                'einst_token_usado'           => $datos['token_usado'] ?? null,
                'einst_respuestas_grupales'   => json_encode($respGrupalesClean, JSON_UNESCAPED_UNICODE),
                'einst_subtotal_grupal'       => $subtotalGrupal,
                'einst_respuestas_individuales'=> json_encode($respIndivClean, JSON_UNESCAPED_UNICODE),
                'einst_observaciones'         => trim((string) ($datos['observaciones'] ?? '')),
                'einst_fecha_evaluacion'      => $datos['fecha_evaluacion'] ?? now()->toDateString(),
                'updated_at'                  => now(),
            ];

            if ($prev) {
                DB::table('evaluacion_instrumento_respuestas')->where('einst_id', $prev->einst_id)->update($row);
                $einstId = $prev->einst_id;
            } else {
                $row['created_at'] = now();
                $einstId = DB::table('evaluacion_instrumento_respuestas')->insertGetId($row);
            }

            // 3. Sincronizar evaluaciones_jurado_estudiante si es jurado o comunidad
            if (in_array($actor, ['jurado', 'comunidad'], true) && $cedulaEval !== '') {
                $nivelLogro = $datos['nivel_logro_cualitativo'] ?? 'Logrado';
                $obsGeneral = trim((string) ($datos['observaciones'] ?? 'Evaluación oficial registrada mediante instrumento PST.'));

                foreach ($respIndivClean as $uid => $det) {
                    DB::table('evaluaciones_jurado_estudiante')->updateOrInsert(
                        [
                            'id_proyecto'      => $idProyecto,
                            'cedula_evaluador' => $cedulaEval,
                            'id_estudiante'    => (int) $uid,
                        ],
                        [
                            'id_equipo'              => $idEquipo,
                            'id_recorrido'           => $recorrido?->id_recorrido,
                            'token_usado'            => $datos['token_usado'] ?? null,
                            'rol_evaluador'          => $actor,
                            'nombre_evaluador'       => trim((string) ($datos['nombre_evaluador'] ?? 'Evaluador')),
                            'institucion_evaluador'  => trim((string) ($datos['cargo_institucion'] ?? '')),
                            'calificacion'           => max(1.0, min(20.0, (float) $det['nota_escala_20'])),
                            'observacion_individual' => $det['observacion'] ?: null,
                            'observacion_general'    => $obsGeneral,
                            'nivel_logro'            => $nivelLogro,
                            'updated_at'             => now(),
                            'created_at'             => now(),
                        ]
                    );
                }
            }

            // 4. Recalcular promedio del actor (en escala 20 pts) desde todos sus instrumentos y sincronizar evaluaciones_emitidas
            $consolidado100 = $instSvc->calcularConsolidado100PorEstudiante($idProyecto, $idEquipo, $trayecto);
            $campoActor = match ($actor) {
                'comunidad'  => 'nota_comunidad',
                'jurado'     => 'nota_jurado',
                'estudiante' => 'nota_estudiante',
                default      => 'nota_docente',
            };

            $valoresActor = collect($consolidado100['estudiantes'])
                ->pluck($campoActor)
                ->filter(fn($v) => $v !== null)
                ->values();

            $promedioActor20 = $valoresActor->isNotEmpty()
                ? round((float) $valoresActor->avg(), 2)
                : 0.0;

            $nivelCalc = $promedioActor20 >= 18.0 ? 'Logrado con Excelencia'
                : ($promedioActor20 >= 16.0 ? 'Logrado'
                : ($promedioActor20 >= 10.0 ? 'En Proceso' : 'No Logrado'));

            $obsFinal = trim((string) ($datos['observaciones'] ?? ''));
            if (!empty($datos['es_transcripcion_fisica'])) {
                $obsFinal = '[TRANSCRIPCIÓN PLANILLA FÍSICA] ' . ($obsFinal ?: 'Notas transcritas desde instrumento físico.');
            }
            if ($obsFinal === '') {
                $obsFinal = "Evaluación registrada con instrumento oficial {$plantilla['titulo']}.";
            }

            if ($recorrido) {
                $evalExistente = DB::table('evaluaciones_emitidas')
                    ->where('id_recorrido', $recorrido->id_recorrido)
                    ->where(function ($q) use ($actor) {
                        if (in_array($actor, ['docente_proyecto', 'tutor'], true)) {
                            $q->whereIn('rol_evaluador', ['docente_proyecto', 'tutor']);
                        } else {
                            $q->where('rol_evaluador', $actor);
                        }
                    })
                    ->first();

                if ($evalExistente) {
                    DB::table('evaluaciones_emitidas')->where('id_evaluacion', $evalExistente->id_evaluacion)->update([
                        'subtotal_cuantitativo'   => $promedioActor20,
                        'observacion_cualitativa' => $obsFinal,
                        'nivel_logro_cualitativo' => $datos['nivel_logro_cualitativo'] ?? $nivelCalc,
                        'estado'                  => 'consolidado',
                        'updated_at'              => now(),
                    ]);
                } else {
                    DB::table('evaluaciones_emitidas')->insert([
                        'id_recorrido'            => $recorrido->id_recorrido,
                        'id_proyecto'             => $idProyecto,
                        'id_profesor'             => in_array($actor, ['docente_proyecto', 'tutor', 'jurado'], true) ? $idEvaluadorUsu : null,
                        'id_estudiante'           => $actor === 'estudiante' ? $idEvaluadorUsu : null,
                        'rol_evaluador'           => $actor,
                        'subtotal_cuantitativo'   => $promedioActor20,
                        'observacion_cualitativa' => $obsFinal,
                        'nivel_logro_cualitativo' => $datos['nivel_logro_cualitativo'] ?? $nivelCalc,
                        'estado'                  => 'consolidado',
                        'created_at'              => now(),
                        'updated_at'              => now(),
                    ]);
                }

                $this->calcularConsolidadoSemestre((int) $recorrido->id_recorrido);
            }

            return [
                'einst_id'       => $einstId,
                'subtotal_grupal'=> $subtotalGrupal,
                'promedio_20'    => $promedioActor20,
                'consolidado'    => $consolidado100,
            ];
        });
    }

    /**
     * Cierra formalmente la Socialización Final y genera el Acta Oficial (Pág. 18) solo si todos los actores están completos.
     */
    public function cerrarActaFinalOficial(int $idProyecto, array $datosActa = []): array
    {
        return DB::transaction(function () use ($idProyecto, $datosActa) {
            $proyecto = DB::table('proyecto_comunidad as p')
                ->join('equipo as e', 'e.equ_id', '=', 'p.pco_id_equ')
                ->where('p.pco_id', $idProyecto)
                ->select('p.*', 'e.equ_id', 'e.equ_id_tra')
                ->first();

            if (!$proyecto) {
                throw new \RuntimeException('Proyecto no encontrado.');
            }

            $trayecto = max(1, min(4, (int) ($proyecto->equ_id_tra ?: 1)));
            $instSvc = app(InstrumentosPstService::class);
            $actores = $instSvc->verificarActoresRequeridos($idProyecto, (int) $proyecto->equ_id, $trayecto);

            if (!$actores['todos_completos']) {
                $faltanNombres = collect($actores['faltantes'])->pluck('nombre')->implode(', ');
                throw new \RuntimeException("No se puede cerrar ni generar el Acta Final porque faltan calificaciones de: {$faltanNombres}. Regístrelas en línea o transcríbalas desde la planilla física.");
            }

            $consolidado100 = $instSvc->calcularConsolidado100PorEstudiante($idProyecto, (int) $proyecto->equ_id, $trayecto);
            $estudiantesRes = [];
            $sumaDef = 0.0;
            $aprobadosCount = 0;

            foreach ($consolidado100['estudiantes'] as $est) {
                $aprob = (bool) $est['aprobado'];
                if ($aprob) $aprobadosCount++;
                $sumaDef += (float) $est['definitiva_100'];
                $estudiantesRes[] = [
                    'usu_id'         => $est['usu_id'],
                    'cedula'         => $est['cedula'],
                    'nombre_completo'=> $est['nombre_completo'],
                    'nota_final'     => $est['definitiva_100'],
                    'aprobado'       => $aprob,
                    'asistencia_pct' => $est['asistencia_pct'],
                ];
            }

            $nEst = count($estudiantesRes);
            $notaS2 = $nEst > 0 ? round($sumaDef / $nEst, 2) : 0.0;

            $s1 = DB::table('recorrido_evaluacion_semestral')
                ->where('id_proyecto', $idProyecto)
                ->where('semestre', 'Semestre 1')
                ->first();
            $notaS1 = ($s1 && (float) $s1->nota_cuantitativa_semestre > 0) ? (float) $s1->nota_cuantitativa_semestre : $notaS2;

            DB::table('recorrido_evaluacion_semestral')
                ->where('id_proyecto', $idProyecto)
                ->where('semestre', 'Semestre 2')
                ->update([
                    'nota_cuantitativa_semestre' => $notaS2,
                    'estado_semestre'            => 'Culminado',
                    'updated_at'                 => now(),
                ]);

            if ($s1 && $s1->estado_semestre !== 'Culminado') {
                DB::table('recorrido_evaluacion_semestral')
                    ->where('id_recorrido', $s1->id_recorrido)
                    ->update([
                        'nota_cuantitativa_semestre' => $notaS1,
                        'estado_semestre'            => 'Culminado',
                        'updated_at'                 => now(),
                    ]);
            }

            $acta = $this->cerrarTrayectoYGenerarActa($idProyecto, (int) $proyecto->equ_id, $notaS1, $notaS2);

            // Actualizar campos oficiales del Acta pág. 18
            $respJurado = DB::table('evaluacion_instrumento_respuestas')
                ->where('einst_id_proyecto', $idProyecto)->where('einst_actor', 'jurado')->first();
            $respComunidad = DB::table('evaluacion_instrumento_respuestas')
                ->where('einst_id_proyecto', $idProyecto)->where('einst_actor', 'comunidad')->first();

            DB::table('actas_finales_trayecto')->where('id_acta', $acta['id_acta'])->update([
                'ciudad_acta'                 => $datosActa['ciudad_acta'] ?? 'Acarigua',
                'hora_acta'                   => $datosActa['hora_acta'] ?? now()->format('h:i A'),
                'titulo_optar'                => $datosActa['titulo_optar'] ?? null,
                'certificacion_optar'         => $datosActa['certificacion_optar'] ?? null,
                'continua_trayecto'           => array_key_exists('continua_trayecto', $datosActa) ? (bool) $datosActa['continua_trayecto'] : ($trayecto < 4 && $aprobadosCount > 0),
                'jurado_institucional_nombre' => $datosActa['jurado_institucional_nombre'] ?? ($respJurado?->einst_nombre_evaluador ?? null),
                'jurado_institucional_cedula' => $datosActa['jurado_institucional_cedula'] ?? ($respJurado?->einst_cedula_evaluador ?? null),
                'vocero_comunidad_nombre'     => $datosActa['vocero_comunidad_nombre'] ?? ($respComunidad?->einst_nombre_evaluador ?? null),
                'vocero_comunidad_cedula'     => $datosActa['vocero_comunidad_cedula'] ?? ($respComunidad?->einst_cedula_evaluador ?? null),
                'resultados_individuales'     => json_encode($estudiantesRes, JSON_UNESCAPED_UNICODE),
                'cerrada'                     => true,
                'updated_at'                  => now(),
            ]);

            // Marcar evaluación de instrumentos como cerrada e inmutable
            DB::table('evaluacion_instrumento_respuestas')
                ->where('einst_id_proyecto', $idProyecto)
                ->update(['einst_cerrado' => true, 'updated_at' => now()]);

            // Sincronizar Socialización Final (tso_orden = 2)
            $socFinal = DB::table('socializacion as s')
                ->join('tipo_socializacion as ts', 'ts.tso_id', '=', 's.soc_id_tso')
                ->where('s.soc_id_equ', $proyecto->equ_id)
                ->where('ts.tso_orden', 2)
                ->select('s.soc_id')
                ->first();

            $aprobadoGeneral = $aprobadosCount > 0 && (float) $acta['calificacion_definitiva_cuantitativa'] >= 16.00;

            if ($socFinal) {
                DB::table('socializacion')->where('soc_id', $socFinal->soc_id)->update([
                    'soc_apto'       => true,
                    'soc_aprobado'   => $aprobadoGeneral,
                    'soc_updated_at' => now(),
                ]);

                foreach ($estudiantesRes as $er) {
                    DB::table('integrante_socializacion')->updateOrInsert(
                        ['iso_id_soc' => $socFinal->soc_id, 'iso_id_usu' => $er['usu_id']],
                        [
                            'iso_asistio'       => true,
                            'iso_avanza'        => $er['aprobado'],
                            'iso_justificacion' => $er['aprobado']
                                ? "Aprobado en Acta Final ({$er['nota_final']}/20 pts)."
                                : ($consolidado100['estudiantes'][array_search($er['usu_id'], array_column($consolidado100['estudiantes'], 'usu_id'))]['reprobado_inasistencia'] ?? false
                                    ? 'Reprobado por inasistencia (<75%).'
                                    : "Reprobado en Acta Final ({$er['nota_final']}/20 pts < 16.00)."),
                        ]
                    );
                }
            }

            // Sincronizar ResultadoProyecto (Aprobado o Aplazado)
            $estadoNombre = $aprobadoGeneral ? 'Aprobado' : 'Aplazado';
            $estadoId = DB::table('estado_proyecto')->whereRaw('LOWER(epr_nombre) LIKE ?', ['%' . strtolower($estadoNombre) . '%'])->value('epr_id')
                ?? ($aprobadoGeneral ? 1 : 2);

            DB::table('resultado_proyecto')->updateOrInsert(
                ['rpr_id_pco' => $idProyecto],
                [
                    'rpr_id_equ'         => $proyecto->equ_id,
                    'rpr_id_tra'         => $trayecto,
                    'rpr_id_epr'         => $estadoId,
                    'rpr_observaciones'  => "Acta Final cerrada ({$acta['calificacion_definitiva_cuantitativa']}/20 pts — {$acta['calificacion_definitiva_cualitativa']}).",
                    'rpr_fecha_registro' => now()->toDateString(),
                    'rpr_status'         => true,
                    'rpr_updated_at'     => now(),
                ]
            );

            return $acta;
        });
    }

    /**
     * Cierra el trayecto y genera el Acta Final oficial con veredicto cualitativo y hash SHA-256.
     */
    public function cerrarTrayectoYGenerarActa(int $id_proyecto, int $id_equipo, float $notaSemestre1, float $notaSemestre2): array
    {
        return DB::transaction(function () use ($id_proyecto, $id_equipo, $notaSemestre1, $notaSemestre2) {
            // Nota definitiva ponderada: 40% Semestre 1 + 60% Semestre 2
            $calificacionDefinitiva = round(($notaSemestre1 * 0.40) + ($notaSemestre2 * 0.60), 2);

            // Veredicto oficial cualitativo
            if ($calificacionDefinitiva >= 19.50) {
                $veredictoCualitativo = 'Aprobado con Mención Honorífica';
            } elseif ($calificacionDefinitiva >= 18.00) {
                $veredictoCualitativo = 'Aprobado con Mención Publicación';
            } elseif ($calificacionDefinitiva >= 16.00) {
                $veredictoCualitativo = 'Aprobado';
            } else {
                $veredictoCualitativo = 'Reprobado';
            }

            // Síntesis integral de ambos semestres
            $recorridos = DB::table('recorrido_evaluacion_semestral')
                ->where('id_proyecto', $id_proyecto)
                ->orderBy('semestre')
                ->get();

            $sintesis = [];
            foreach ($recorridos as $rec) {
                $sintesis[] = "=== {$rec->semestre} (Calificación: {$rec->nota_cuantitativa_semestre} pts) ===\n" . ($rec->valoracion_cualitativa_semestre ?: 'Sin observaciones.');
            }
            $sintesisIntegral = implode("\n\n", $sintesis);

            // Notas específicas de los 4 actores en Semestre 2
            $s2 = $recorridos->firstWhere('semestre', 'Semestre 2');

            // Generar hash único de verificación
            $hashString = "UPTP-PST-ACTA-PROYECTO-{$id_proyecto}-EQUIPO-{$id_equipo}-NOTA-{$calificacionDefinitiva}-" . now()->format('YmdHis') . '-' . Str::random(12);
            $hashVerificacion = hash('sha256', $hashString);

            $actaExistente = DB::table('actas_finales_trayecto')
                ->where('id_proyecto', $id_proyecto)
                ->first();

            $actaData = [
                'id_proyecto'                         => $id_proyecto,
                'id_equipo'                           => $id_equipo,
                'nota_semestre_1'                     => $notaSemestre1,
                'nota_semestre_2'                     => $notaSemestre2,
                'nota_docente'                        => $s2 ? $s2->nota_docente : null,
                'nota_jurado'                         => $s2 ? $s2->nota_jurado : null,
                'nota_comunidad'                      => $s2 ? $s2->nota_comunidad : null,
                'nota_estudiante'                     => $s2 ? $s2->nota_estudiante : null,
                'calificacion_definitiva_cuantitativa' => $calificacionDefinitiva,
                'calificacion_definitiva_cualitativa' => $veredictoCualitativo,
                'sintesis_cualitativa_integral'       => $sintesisIntegral,
                'hash_verificacion'                   => $actaExistente ? $actaExistente->hash_verificacion : $hashVerificacion,
                'cerrada'                             => true,
                'fecha_cierre'                        => now(),
                'updated_at'                          => now(),
            ];

            if ($actaExistente) {
                DB::table('actas_finales_trayecto')
                    ->where('id_acta', $actaExistente->id_acta)
                    ->update($actaData);
                $id_acta = $actaExistente->id_acta;
            } else {
                $actaData['created_at'] = now();
                $id_acta = DB::table('actas_finales_trayecto')->insertGetId($actaData);
            }

            // Consecuencia académica si reprueba (< 16.00 pts)
            if ($veredictoCualitativo === 'Reprobado') {
                $estadoAplazadoId = DB::table('estado_proyecto')
                    ->whereRaw("LOWER(epr_nombre) LIKE '%aplazado%'")
                    ->value('epr_id') ?? 2;

                DB::table('proyecto_comunidad')
                    ->where('pco_id', $id_proyecto)
                    ->update([
                        'pco_cerrado_aplazado'   => true,
                        'pco_estado_postulacion' => 'aplazado_cerrado',
                    ]);

                DB::table('resultado_proyecto')->updateOrInsert(
                    ['rpr_id_pco' => $id_proyecto],
                    [
                        'rpr_id_equ'         => $id_equipo,
                        'rpr_id_tra'         => DB::table('equipo')->where('equ_id', $id_equipo)->value('equ_id_tra') ?? 1,
                        'rpr_id_epr'         => $estadoAplazadoId,
                        'rpr_observaciones'  => "Proyecto Aplazado/Cerrado automáticamente por calificación definitiva {$calificacionDefinitiva}/20 pts.",
                        'rpr_fecha_registro' => now()->toDateString(),
                        'rpr_status'         => true,
                        'rpr_updated_at'     => now(),
                    ]
                );

                $integrantesIds = DB::table('equipo_integrante')
                    ->where('ein_id_equ', $id_equipo)
                    ->where('ein_status', true)
                    ->pluck('ein_id_usu');

                if ($integrantesIds->isNotEmpty()) {
                    DB::table('usuario')
                        ->whereIn('usu_id', $integrantesIds)
                        ->where('usu_habilitado_avance', false)
                        ->update(['usu_estado_academico' => 'reprobado']);
                }
            }

            return array_merge(['id_acta' => $id_acta], $actaData);
        });
    }

    /**
     * Obtiene el recorrido completo de evaluación de un proyecto con sus datos relacionados.
     */
    public function obtenerRecorridoCompleto(int $id_proyecto): ?object
    {
        $proyecto = DB::table('proyecto_comunidad as p')
            ->join('equipo as e', 'e.equ_id', '=', 'p.pco_id_equ')
            ->leftJoin('trayecto as t', 't.tra_id', '=', 'e.equ_id_tra')
            ->leftJoin('seccion as s', 's.sec_id', '=', 'e.equ_id_sec')
            ->leftJoin('comunidad as c', 'c.com_id', '=', 'p.pco_id_com')
            ->leftJoin('tutor as tut', function ($j) {
                $j->on('tut.tut_id_equ', '=', 'e.equ_id')->where('tut.tut_status', true);
            })
            ->leftJoin('usuario as u_tut', 'u_tut.usu_id', '=', 'tut.tut_id_usu')
            ->leftJoin('responsable_comunidad as rc', function ($j) {
                $j->on('rc.rco_id_com', '=', 'c.com_id')->where('rc.rco_status', true);
            })
            ->leftJoin('usuario as u_rc', 'u_rc.usu_id', '=', 'rc.rco_id_usu')
            ->where('p.pco_id', $id_proyecto)
            ->select([
                'p.pco_id as id_proyecto',
                'p.pco_resumen as resumen',
                'p.pco_linea_investigacion as linea_investigacion',
                'p.pco_fecha_aprobacion as fecha_aprobacion',
                'p.pco_localidad as localidad',
                'p.pco_entrega_cd as entrega_cd',
                'p.pin_defensa',
                'p.token_jurado',
                'p.token_jurado_expira_at',
                'e.equ_id as id_equipo',
                'e.equ_codigo as codigo_equipo',
                'e.equ_titulo as titulo_proyecto',
                't.tra_id as id_trayecto',
                't.tra_nombre as trayecto_nombre',
                's.sec_codigo as seccion_codigo',
                'c.com_nombre as comunidad_nombre',
                'c.com_ubicacion as comunidad_ubicacion',
                'u_tut.usu_id as tutor_id',
                'u_tut.usu_primer_nombre as tutor_nombre',
                'u_tut.usu_primer_apellido as tutor_apellido',
                'u_tut.usu_cedula as tutor_cedula',
                'u_tut.usu_email as tutor_email',
                DB::raw("CONCAT(u_rc.usu_primer_nombre, ' ', u_rc.usu_primer_apellido) as responsable_comunitario"),
            ])
            ->first();

        if (!$proyecto) {
            return null;
        }

        // Asegurar que el recorrido y el PIN estén inicializados
        $this->inicializarRecorridoProyecto((int) $proyecto->id_proyecto, (int) $proyecto->id_equipo, (int) $proyecto->id_trayecto);

        // Recargar PIN por si fue generado en la inicialización
        if (empty($proyecto->pin_defensa)) {
            $proyecto->pin_defensa = DB::table('proyecto_comunidad')->where('pco_id', $id_proyecto)->value('pin_defensa');
        }

        $semestres = DB::table('recorrido_evaluacion_semestral')
            ->where('id_proyecto', $id_proyecto)
            ->orderBy('semestre')
            ->get()
            ->map(function ($sem) use ($id_proyecto, $proyecto) {
                $sem->evaluaciones = DB::table('evaluaciones_emitidas as ee')
                    ->leftJoin('usuario as u', 'u.usu_id', '=', 'ee.id_profesor')
                    ->leftJoin('usuario as u_est', 'u_est.usu_id', '=', 'ee.id_estudiante')
                    ->leftJoin('rubricas as rub', function ($j) use ($sem, $proyecto) {
                        $j->on('rub.id_trayecto', '=', DB::raw((int) $proyecto->id_trayecto))
                          ->on('rub.semestre', '=', DB::raw("'" . $sem->semestre . "'"))
                          ->on('rub.rol_evaluador', '=', 'ee.rol_evaluador')
                          ->where('rub.activo', true);
                    })
                    ->where('ee.id_recorrido', $sem->id_recorrido)
                    ->select([
                        'ee.*',
                        'ee.subtotal_cuantitativo as calificacion_cuantitativa',
                        'u.usu_primer_nombre as prof_nombre',
                        'u.usu_primer_apellido as prof_apellido',
                        'u.usu_cedula as prof_cedula',
                        DB::raw("COALESCE(u.usu_primer_nombre, u_est.usu_primer_nombre) as evaluador_nombre"),
                        DB::raw("COALESCE(u.usu_primer_apellido, u_est.usu_primer_apellido) as evaluador_apellido"),
                        DB::raw("COALESCE(rub.peso_porcentual, CASE WHEN ee.rol_evaluador IN ('docente_proyecto', 'tutor') THEN (CASE WHEN '{$sem->semestre}' = 'Semestre 1' THEN 60.00 ELSE 40.00 END) WHEN ee.rol_evaluador = 'jurado' THEN 30.00 WHEN ee.rol_evaluador = 'comunidad' THEN (CASE WHEN '{$sem->semestre}' = 'Semestre 1' THEN 40.00 ELSE 20.00 END) WHEN ee.rol_evaluador = 'estudiante' THEN 10.00 ELSE 25.00 END) as peso_porcentual"),
                    ])
                    ->get();

                return $sem;
            });

        $acta = DB::table('actas_finales_trayecto')
            ->where('id_proyecto', $id_proyecto)
            ->first();

        // Integrantes del equipo
        $integrantes = DB::table('equipo_integrante as ei')
            ->join('usuario as u', 'u.usu_id', '=', 'ei.ein_id_usu')
            ->where('ei.ein_id_equ', $proyecto->id_equipo)
            ->where('ei.ein_status', true)
            ->select([
                'u.usu_id as id_estudiante',
                'u.usu_cedula as cedula',
                'u.usu_cedula as usu_cedula',
                'u.usu_primer_nombre as primer_nombre',
                'u.usu_primer_nombre as usu_primer_nombre',
                'u.usu_primer_apellido as primer_apellido',
                'u.usu_primer_apellido as usu_primer_apellido',
                'u.usu_telefono as telefono',
                'u.usu_email as email',
                'ei.ein_es_lider as es_lider',
                'ei.ein_es_lider',
            ])
            ->get();

        return (object) [
            'proyecto'    => $proyecto,
            'semestres'   => $semestres,
            'acta'        => $acta,
            'integrantes' => $integrantes,
        ];
    }

    /**
     * Candado de Prelación Académica (Reglamento PNF):
     * Valida que un estudiante no pueda ser inscrito en un trayecto superior (Trayecto II, III, IV)
     * si su expediente del trayecto anterior no está aprobado con calificación definitiva >= 16.00 puntos.
     *
     * Retorna null si cumple la prelación, o un mensaje descriptivo si está bloqueado.
     */
    public function verificarPrelacionEstudiante(int $idEstudiante, int $numeroTrayectoDestino): ?string
    {
        $usuario = DB::table('usuario')->where('usu_id', $idEstudiante)->first();
        $nombreCompleto = $usuario ? trim("{$usuario->usu_primer_nombre} {$usuario->usu_primer_apellido} (C.I. {$usuario->usu_cedula})") : "Estudiante ID {$idEstudiante}";

        // Bloqueo explícito si el estudiante fue marcado como Reprobado o Aplazado y no tiene habilitación explícita
        $estadoAcad = mb_strtolower($usuario->usu_estado_academico ?? 'regular', 'UTF-8');
        $habilitadoExcepcion = (bool) ($usuario->usu_habilitado_avance ?? false);
        if (in_array($estadoAcad, ['reprobado', 'aplazado'], true) && !$habilitadoExcepcion) {
            return "Bloqueado: El estudiante {$nombreCompleto} está marcado como '{$estadoAcad}' y requiere habilitación explícita de Coordinación para ser inscrito o avanzar a un semestre/trayecto/turno superior.";
        }

        // En Trayecto 1 no aplica prelación de trayecto anterior
        if ($numeroTrayectoDestino <= 1) {
            return null;
        }

        $numeroTrayectoPrevio = $numeroTrayectoDestino - 1;

        // Buscar si el estudiante tiene expediente o equipo en el trayecto previo
        $equipoPrevio = DB::table('equipo_integrante as ei')
            ->join('equipo as e', 'e.equ_id', '=', 'ei.ein_id_equ')
            ->join('trayecto as t', 't.tra_id', '=', 'e.equ_id_tra')
            ->where('ei.ein_id_usu', $idEstudiante)
            ->where('t.tra_numero', $numeroTrayectoPrevio)
            ->select('e.equ_id', 'e.equ_codigo', 't.tra_nombre')
            ->first();

        // Si el estudiante tiene historial registrado en el trayecto previo:
        if ($equipoPrevio) {
            // 1. Verificar si el proyecto de su equipo previo tiene Acta Final cerrada con >= 16.00
            $acta = DB::table('actas_finales_trayecto as aft')
                ->join('proyecto_comunidad as pco', 'pco.pco_id', '=', 'aft.id_proyecto')
                ->where('pco.pco_id_equ', $equipoPrevio->equ_id)
                ->select('aft.calificacion_definitiva_cuantitativa', 'aft.calificacion_definitiva_cualitativa', 'aft.cerrada')
                ->first();

            if ($acta) {
                $nota = (float) $acta->calificacion_definitiva_cuantitativa;
                if ($nota < 16.00) {
                    return "El estudiante {$nombreCompleto} no cumple con el candado de prelación: su expediente en {$equipoPrevio->tra_nombre} (Equipo {$equipoPrevio->equ_codigo}) fue calificado con {$nota}/20 pts. La normativa del PNF exige una calificación mínima aprobatoria de 16.00 puntos para avanzar al siguiente trayecto.";
                }
                return null; // Aprobado con nota >= 16.00
            }

            // 2. Verificar si tiene calificación individual registrada por jurado
            $califIndiv = DB::table('evaluaciones_jurado_estudiante as eje')
                ->join('proyecto_comunidad as pco', 'pco.pco_id', '=', 'eje.id_proyecto')
                ->where('pco.pco_id_equ', $equipoPrevio->equ_id)
                ->where('eje.id_estudiante', $idEstudiante)
                ->avg('eje.calificacion');

            if ($califIndiv !== null) {
                $notaInd = round((float) $califIndiv, 2);
                if ($notaInd < 16.00) {
                    return "El estudiante {$nombreCompleto} no cumple con el candado de prelación: su calificación en {$equipoPrevio->tra_nombre} es de {$notaInd}/20 pts (mínimo aprobatorio reglamentario: 16.00 puntos).";
                }
                return null;
            }

            // 3. Verificar si el resultado_proyecto está aprobado
            $resultadoAprobado = DB::table('resultado_proyecto as rp')
                ->join('estado_proyecto as ep', 'ep.epr_id', '=', 'rp.rpr_id_epr')
                ->where('rp.rpr_id_equ', $equipoPrevio->equ_id)
                ->where('ep.epr_nombre', 'like', '%Aprobado%')
                ->exists();

            if ($resultadoAprobado) {
                return null;
            }

            // Si estuvo en el trayecto previo pero su proyecto no ha sido culminado o no tiene acta aprobada
            return "El estudiante {$nombreCompleto} no cumple con el candado de prelación: su expediente en {$equipoPrevio->tra_nombre} (Equipo {$equipoPrevio->equ_codigo}) aún no cuenta con Acta de Evaluación Final aprobada con al menos 16.00 puntos.";
        }

        return null;
    }

    /**
     * Calcula métricas individuales por integrante (por cédula) según Reglamento PNF:
     * - Mínimo aprobatorio reglamentario: 16.00 puntos.
     * - Asistencia mínima reglamentaria: 75% (más de 25% de inasistencias conlleva reprobación individual
     *   sin afectar las notas del resto de compañeros del equipo).
     */
    public function calcularMetricasIndividualesEquipo(int $idEquipo, ?int $idProyecto = null): array
    {
        $seguimientosIds = DB::table('seguimiento_equipo')
            ->where('seq_id_equ', $idEquipo)
            ->pluck('seq_id');

        $totalCortes = $seguimientosIds->count();

        $integrantes = DB::table('equipo_integrante as ei')
            ->join('usuario as u', 'u.usu_id', '=', 'ei.ein_id_usu')
            ->where('ei.ein_id_equ', $idEquipo)
            ->where('ei.ein_status', true)
            ->select(
                'u.usu_id',
                'u.usu_cedula',
                'u.usu_primer_nombre',
                'u.usu_primer_apellido',
                'ei.ein_es_lider'
            )
            ->get();

        // Nota grupal de acta final si existe
        $actaNota = null;
        if ($idProyecto) {
            $acta = DB::table('actas_finales_trayecto')->where('id_proyecto', $idProyecto)->first();
            $actaNota = $acta ? (float) $acta->calificacion_definitiva_cuantitativa : null;
        }

        $resultado = [];

        foreach ($integrantes as $est) {
            $asistidos = 0;
            $inasistencias = 0;

            if ($totalCortes > 0) {
                $registrosAsist = DB::table('asistencia_punto_control')
                    ->whereIn('apc_id_seq', $seguimientosIds)
                    ->where('apc_id_usu', $est->usu_id)
                    ->get();

                $asistidos = $registrosAsist->filter(fn($r) => (bool) $r->apc_asistio || (bool) $r->apc_justificado)->count();
                $inasistencias = $registrosAsist->filter(fn($r) => !(bool) $r->apc_asistio && !(bool) $r->apc_justificado)->count();

                // Si hubo cortes evaluados donde el registro no existía, contabilizarlos sobre los registros reales
                $baseCortes = max(1, $registrosAsist->count());
                if ($registrosAsist->count() === 0) {
                    $porcAsist = 100.0;
                    $porcInasist = 0.0;
                } else {
                    $porcAsist = round(($asistidos / $baseCortes) * 100, 1);
                    $porcInasist = round(($inasistencias / $baseCortes) * 100, 1);
                }
            } else {
                $porcAsist = 100.0;
                $porcInasist = 0.0;
            }

            $reprobadoInasistencia = $totalCortes > 0 && $porcInasist > 25.0;

            // Nota individual del estudiante (si existe evaluación individual de jurado)
            $notaIndiv = null;
            if ($idProyecto) {
                $avgIndiv = DB::table('evaluaciones_jurado_estudiante')
                    ->where('id_proyecto', $idProyecto)
                    ->where('id_estudiante', $est->usu_id)
                    ->avg('calificacion');
                if ($avgIndiv !== null) {
                    $notaIndiv = round((float) $avgIndiv, 2);
                }
            }

            $notaFinal = $notaIndiv ?? $actaNota;

            if ($reprobadoInasistencia) {
                $condicion = 'Reprobado por Inasistencia (>25% faltas)';
                $aprobado = false;
            } elseif ($notaFinal !== null) {
                $aprobado = $notaFinal >= 16.00;
                $condicion = $aprobado ? 'Aprobado' : 'Reprobado (Nota < 16.00 pts)';
            } else {
                $aprobado = null;
                $condicion = 'En Curso';
            }

            $resultado[$est->usu_id] = [
                'usu_id'                 => $est->usu_id,
                'cedula'                 => $est->usu_cedula,
                'nombre_completo'        => trim("{$est->usu_primer_nombre} {$est->usu_primer_apellido}"),
                'es_lider'               => (bool) $est->ein_es_lider,
                'total_cortes'           => $totalCortes,
                'asistidos'              => $asistidos,
                'inasistencias'          => $inasistencias,
                'porcentaje_asistencia'  => $porcAsist,
                'porcentaje_inasistencia'=> $porcInasist,
                'reprobado_inasistencia' => $reprobadoInasistencia,
                'nota_individual'        => $notaFinal,
                'aprobado_individual'    => $aprobado,
                'condicion_pnf'          => $condicion,
            ];
        }

        return $resultado;
    }
}
