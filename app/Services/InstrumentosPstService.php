<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Catálogo oficial de Instrumentos de Evaluación PST (Actualizados enero 2018).
 * Extraído fielmente por Actor y Trayecto (PST I, II, III y IV) desde INSTRUMENTOS PST 2018 (1).pdf.
 */
class InstrumentosPstService
{
    /**
     * Retorna todos los instrumentos oficiales disponibles para un Trayecto (1..4) y Actor específico.
     */
    public function obtenerPlantillasPorTrayectoYActor(int $trayecto, string $actor): array
    {
        $trayecto = max(1, min(4, $trayecto));
        $actorNorm = in_array($actor, ['tutor', 'docente', 'docente_proyecto'], true) ? 'docente_proyecto' : $actor;

        $todos = $this->catalogoCompleto();
        $filtrados = [];

        foreach ($todos as $inst) {
            if ($inst['actor'] === $actorNorm && in_array($trayecto, $inst['trayectos'], true)) {
                $filtrados[] = $inst;
            }
        }

        return $filtrados;
    }

    /**
     * Retorna una plantilla por su código único (o la principal por defecto del actor/trayecto).
     */
    public function obtenerPlantilla(int $trayecto, string $actor, ?string $codigo = null): ?array
    {
        $lista = $this->obtenerPlantillasPorTrayectoYActor($trayecto, $actor);
        if (empty($lista)) {
            return null;
        }
        if ($codigo) {
            foreach ($lista as $inst) {
                if ($inst['codigo'] === $codigo) {
                    return $inst;
                }
            }
        }
        return $lista[0];
    }

    /**
     * Lista de planillas oficiales para menú / descarga PDF de un trayecto.
     */
    public function listarPlantillasDelTrayecto(int $trayecto): array
    {
        $trayecto = max(1, min(4, $trayecto));
        $resultado = [];
        foreach ($this->catalogoCompleto() as $inst) {
            if (in_array($trayecto, $inst['trayectos'], true)) {
                $resultado[] = [
                    'codigo'               => $inst['codigo'],
                    'actor'                => $inst['actor'],
                    'actor_label'          => $inst['actor_label'],
                    'titulo'               => $inst['titulo'],
                    'subtitulo'            => $inst['subtitulo'],
                    'valor_porcentual'     => $inst['valor_porcentual'],
                    'puntaje_max_grupal'   => $inst['puntaje_max_grupal'],
                    'puntaje_max_individual'=> $inst['puntaje_max_individual'],
                    'puntaje_max_total'    => $inst['puntaje_max_total'],
                ];
            }
        }
        return $resultado;
    }

    /**
     * Unidades curriculares oficiales por trayecto (Págs. 7, 10, 13, 16 del PDF) para la Planilla Resumen PST.
     */
    public function obtenerUnidadesCurricularesPorTrayecto(int $trayecto): array
    {
        return match (max(1, min(4, $trayecto))) {
            1 => [
                'Matemática I', 'Arquitectura del Computador', 'Formación Crítica I',
                'Algorítmica y Programación', 'Electiva I', 'Idiomas',
                'Actividades Acreditables I', 'Proyecto Socio Tecnológico I',
            ],
            2 => [
                'Matemática II', 'Redes de Computadoras', 'Formación Crítica II',
                'Programación II', 'Electiva II', 'Base de Datos',
                'Actividades Acreditables II', 'Proyecto Socio Tecnológico II',
                'Ingeniería del Software I',
            ],
            3 => [
                'Matemática Aplicada', 'Sistemas Operativos', 'Investigación de Operaciones',
                'Formación Crítica III', 'Electiva III', 'Modelado de Base de Datos',
                'Actividades Acreditables III', 'Proyecto Socio Tecnológico III',
                'Ingeniería del Software II',
            ],
            default => [
                'Redes Avanzadas', 'Electiva IV', 'Auditoría Informática',
                'Seguridad Informática', 'Formación Crítica IV', 'Idiomas',
                'Actividades Acreditables IV', 'Proyecto Socio Tecnológico IV',
                'Administración de Base de Datos', 'Gestión de Proyectos Informáticos',
            ],
        };
    }

    /**
     * Calcula la evaluación continua del Docente (desde el día 1) a partir de Puntos de Control,
     * Seguimientos de equipo y Asistencias individuales.
     */
    public function calcularEvaluacionContinuaDocente(int $idEquipo): array
    {
        $puntosTotal = DB::table('punto_control')
            ->where('puc_id_equ', $idEquipo)
            ->where('puc_status', true)
            ->count();

        $seguimientos = DB::table('seguimiento_equipo')
            ->where('seq_id_equ', $idEquipo)
            ->get();

        $puntosEvaluados = $seguimientos->count();
        $puntosCumplidos = $seguimientos->where('seq_cumplido', true)->count();

        $avgValoracion = $seguimientos->whereNotNull('seq_valoracion_avance')->avg('seq_valoracion_avance');
        $porcCumplimiento = $puntosTotal > 0 ? round(($puntosCumplidos / $puntosTotal) * 100, 1) : 0.0;

        // Nota grupal continua base 0..20 basada en puntos cumplidos y valoración de avance
        if ($puntosEvaluados > 0) {
            $factorCumpl = $puntosTotal > 0 ? ($puntosCumplidos / $puntosTotal) : ($puntosCumplidos / $puntosEvaluados);
            $notaCumpl = $factorCumpl * 20.0;
            $notaAvance = $avgValoracion !== null ? ((float) $avgValoracion / 100.0) * 20.0 : $notaCumpl;
            $notaContinuaGrupal = round(($notaCumpl * 0.60) + ($notaAvance * 0.40), 2);
        } else {
            $notaContinuaGrupal = null;
        }

        // Asistencia continua por estudiante
        $seqIds = $seguimientos->pluck('seq_id');
        $integrantes = DB::table('equipo_integrante as ei')
            ->join('usuario as u', 'u.usu_id', '=', 'ei.ein_id_usu')
            ->where('ei.ein_id_equ', $idEquipo)
            ->where('ei.ein_status', true)
            ->select('u.usu_id', 'u.usu_cedula', 'u.usu_primer_nombre', 'u.usu_primer_apellido')
            ->get();

        $porEstudiante = [];
        foreach ($integrantes as $est) {
            if ($seqIds->isEmpty()) {
                $porEstudiante[$est->usu_id] = [
                    'asistencia_pct'    => 100.0,
                    'nota_continua_20'  => $notaContinuaGrupal,
                ];
                continue;
            }
            $asists = DB::table('asistencia_punto_control')
                ->whereIn('apc_id_seq', $seqIds)
                ->where('apc_id_usu', $est->usu_id)
                ->get();

            $totalReg = $asists->count();
            $cumplReg = $asists->filter(fn($a) => (bool) $a->apc_asistio || (bool) $a->apc_justificado)->count();
            $asistPct = $totalReg > 0 ? round(($cumplReg / $totalReg) * 100, 1) : 100.0;

            // Ponderar nota continua grupal por asistencia del estudiante
            $notaInd = $notaContinuaGrupal !== null
                ? round($notaContinuaGrupal * min(1.0, max(0.5, $asistPct / 100.0)), 2)
                : null;

            $porEstudiante[$est->usu_id] = [
                'asistencia_pct'   => $asistPct,
                'nota_continua_20' => $notaInd,
            ];
        }

        return [
            'puntos_total'        => $puntosTotal,
            'puntos_evaluados'    => $puntosEvaluados,
            'puntos_cumplidos'    => $puntosCumplidos,
            'porcentaje_cumpl'    => $porcCumplimiento,
            'nota_continua_20'    => $notaContinuaGrupal,
            'por_estudiante'      => $porEstudiante,
        ];
    }

    /**
     * Verifica qué actores requeridos han emitido evaluación y cuáles faltan para poder cerrar el Acta Final.
     */
    public function verificarActoresRequeridos(int $idProyecto, int $idEquipo, int $trayecto): array
    {
        $trayecto = max(1, min(4, $trayecto));

        $respuestas = DB::table('evaluacion_instrumento_respuestas')
            ->where('einst_id_proyecto', $idProyecto)
            ->get()
            ->groupBy('einst_actor');

        $recorridoS2 = DB::table('recorrido_evaluacion_semestral')
            ->where('id_proyecto', $idProyecto)
            ->where('semestre', 'Semestre 2')
            ->first();

        $emitidasS2 = $recorridoS2
            ? DB::table('evaluaciones_emitidas')->where('id_recorrido', $recorridoS2->id_recorrido)->where('estado', 'consolidado')->get()
            : collect([]);

        $tieneDocente = $respuestas->has('docente_proyecto')
            || $emitidasS2->contains(fn($e) => in_array($e->rol_evaluador, ['docente_proyecto', 'tutor'], true));
        $tieneComunidad = $respuestas->has('comunidad')
            || $emitidasS2->contains('rol_evaluador', 'comunidad');
        $tieneJurado = $respuestas->has('jurado')
            || $emitidasS2->contains('rol_evaluador', 'jurado');
        $tieneEstudiante = $respuestas->has('estudiante')
            || $emitidasS2->contains('rol_evaluador', 'estudiante');

        $actores = [
            'docente_proyecto' => [
                'rol'       => 'docente_proyecto',
                'nombre'    => 'Docente de Proyecto (Evaluación Continua + Cierre)',
                'peso'      => 40,
                'completo'  => $tieneDocente,
            ],
            'jurado' => [
                'rol'       => 'jurado',
                'nombre'    => $trayecto === 1 ? 'Jurado / Docente Arquitectura (Soporte Técnico)' : 'Jurado / Representante Institucional',
                'peso'      => 30,
                'completo'  => $tieneJurado,
            ],
            'comunidad' => [
                'rol'       => 'comunidad',
                'nombre'    => 'Vocero / Representante de la Comunidad',
                'peso'      => 20,
                'completo'  => $tieneComunidad,
            ],
            'estudiante' => [
                'rol'       => 'estudiante',
                'nombre'    => 'Estudiante (Autoevaluación)',
                'peso'      => 10,
                'completo'  => $tieneEstudiante,
            ],
        ];

        $faltantes = collect($actores)->filter(fn($a) => !$a['completo'])->values()->all();

        return [
            'todos_completos' => empty($faltantes),
            'actores'         => $actores,
            'faltantes'       => $faltantes,
        ];
    }

    /**
     * Consolida la nota al 100% por estudiante combinando:
     * - Docente (40%: Evaluación continua + instrumentos de cierre PDF del trayecto)
     * - Jurado / Institución (30%)
     * - Comunidad (20%)
     * - Estudiante Autoevaluación (10%)
     */
    public function calcularConsolidado100PorEstudiante(int $idProyecto, int $idEquipo, int $trayecto): array
    {
        $trayecto = max(1, min(4, $trayecto));
        $continua = $this->calcularEvaluacionContinuaDocente($idEquipo);

        $respuestas = DB::table('evaluacion_instrumento_respuestas')
            ->where('einst_id_proyecto', $idProyecto)
            ->orderByDesc('updated_at')
            ->get();

        $recorridoS2 = DB::table('recorrido_evaluacion_semestral')
            ->where('id_proyecto', $idProyecto)
            ->where('semestre', 'Semestre 2')
            ->first();

        $integrantes = DB::table('equipo_integrante as ei')
            ->join('usuario as u', 'u.usu_id', '=', 'ei.ein_id_usu')
            ->where('ei.ein_id_equ', $idEquipo)
            ->where('ei.ein_status', true)
            ->select('u.usu_id', 'u.usu_cedula', 'u.usu_primer_nombre', 'u.usu_primer_apellido', 'ei.ein_es_lider')
            ->get();

        $juradoIndividualFallback = DB::table('evaluaciones_jurado_estudiante')
            ->where('id_proyecto', $idProyecto)
            ->get()
            ->groupBy('id_estudiante');

        $resultado = [];
        foreach ($integrantes as $est) {
            $uid = (int) $est->usu_id;

            // 1. Comunidad (escala 0..20)
            $notaCom = $this->extraerNotaActorEstudiante($respuestas->where('einst_actor', 'comunidad'), $uid)
                ?? $this->extraerNotaJuradoTabla($juradoIndividualFallback->get($uid), 'comunidad')
                ?? ($recorridoS2?->nota_comunidad !== null ? (float) $recorridoS2->nota_comunidad : null);

            // 2. Jurado / Institución (escala 0..20)
            $notaJur = $this->extraerNotaActorEstudiante($respuestas->where('einst_actor', 'jurado'), $uid)
                ?? $this->extraerNotaJuradoTabla($juradoIndividualFallback->get($uid), 'jurado')
                ?? ($recorridoS2?->nota_jurado !== null ? (float) $recorridoS2->nota_jurado : null);

            // 3. Estudiante Autoevaluación (escala 0..20, desde 0..10 pts x 2)
            $notaAuto10 = $this->extraerNotaActorEstudiante($respuestas->where('einst_actor', 'estudiante'), $uid, true);
            $notaEst = $notaAuto10 !== null
                ? round(min(20.0, $notaAuto10 * 2.0), 2)
                : ($recorridoS2?->nota_estudiante !== null ? (float) $recorridoS2->nota_estudiante : null);

            // 4. Docente de Proyecto (40%: combina continua + instrumentos de cierre PDF del docente)
            $notaDocCierre = $this->extraerNotaActorEstudiante($respuestas->where('einst_actor', 'docente_proyecto'), $uid);
            $notaDocContinua = $continua['por_estudiante'][$uid]['nota_continua_20'] ?? $continua['nota_continua_20'];
            $notaDocFallback = $recorridoS2?->nota_docente !== null ? (float) $recorridoS2->nota_docente : null;

            if ($notaDocCierre !== null && $notaDocContinua !== null) {
                $notaDoc = round(($notaDocCierre * 0.70) + ($notaDocContinua * 0.30), 2);
            } else {
                $notaDoc = $notaDocCierre ?? $notaDocContinua ?? $notaDocFallback;
            }

            // Consolidación ponderada 100%: Docente 40% + Jurado 30% + Comunidad 20% + Autoevaluación 10%
            $aporteDoc = $notaDoc !== null ? round($notaDoc * 0.40, 2) : null;
            $aporteJur = $notaJur !== null ? round($notaJur * 0.30, 2) : null;
            $aporteCom = $notaCom !== null ? round($notaCom * 0.20, 2) : null;
            $aporteEst = $notaEst !== null ? round($notaEst * 0.10, 2) : null;

            $completo = $aporteDoc !== null && $aporteJur !== null && $aporteCom !== null && $aporteEst !== null;
            $definitiva = round(($aporteDoc ?? 0) + ($aporteJur ?? 0) + ($aporteCom ?? 0) + ($aporteEst ?? 0), 2);

            $asistPct = $continua['por_estudiante'][$uid]['asistencia_pct'] ?? 100.0;
            $reprobadoInasist = $continua['puntos_evaluados'] > 0 && $asistPct < 75.0;

            $resultado[] = [
                'usu_id'                 => $uid,
                'cedula'                 => $est->usu_cedula,
                'nombre_completo'        => trim("{$est->usu_primer_nombre} {$est->usu_primer_apellido}"),
                'es_lider'               => (bool) $est->ein_es_lider,
                'asistencia_pct'         => $asistPct,
                'reprobado_inasistencia' => $reprobadoInasist,
                'nota_docente_continua'  => $notaDocContinua,
                'nota_docente_cierre'    => $notaDocCierre,
                'nota_docente'           => $notaDoc,
                'nota_jurado'            => $notaJur,
                'nota_comunidad'         => $notaCom,
                'nota_autoevaluacion_10' => $notaAuto10 ?? ($notaEst !== null ? round($notaEst / 2.0, 2) : null),
                'nota_estudiante'        => $notaEst,
                'aporte_docente_40'      => $aporteDoc,
                'aporte_jurado_30'       => $aporteJur,
                'aporte_comunidad_20'    => $aporteCom,
                'aporte_estudiante_10'   => $aporteEst,
                'definitiva_100'         => $definitiva,
                'completo'               => $completo,
                'aprobado'               => $completo && !$reprobadoInasist && $definitiva >= 16.00,
            ];
        }

        return [
            'evaluacion_continua' => $continua,
            'estudiantes'         => $resultado,
        ];
    }

    private function extraerNotaActorEstudiante($registros, int $uid, bool $esAutoevaluacion = false): ?float
    {
        if ($registros->isEmpty()) {
            return null;
        }
        $notas = [];
        foreach ($registros as $reg) {
            $indiv = $reg->einst_respuestas_individuales ? json_decode($reg->einst_respuestas_individuales, true) : [];
            if (is_array($indiv) && isset($indiv[(string) $uid])) {
                $dato = $indiv[(string) $uid];
                if ($esAutoevaluacion && isset($dato['subtotal_individual'])) {
                    $notas[] = (float) $dato['subtotal_individual'];
                } elseif (isset($dato['nota_escala_20'])) {
                    $notas[] = (float) $dato['nota_escala_20'];
                }
            } elseif (!$esAutoevaluacion && (float) $reg->einst_subtotal_grupal > 0 && empty($indiv)) {
                // Instrumentos puramente grupales (ej: Informe Técnico / Implantación)
                $plantilla = $this->obtenerPlantilla((int) $reg->einst_trayecto, $reg->einst_actor, $reg->einst_codigo_instrumento);
                $maxGrupal = (float) ($plantilla['puntaje_max_grupal'] ?? 20.0);
                if ($maxGrupal > 0) {
                    $notas[] = round(((float) $reg->einst_subtotal_grupal / $maxGrupal) * 20.0, 2);
                }
            }
        }
        if (empty($notas)) {
            return null;
        }
        return round(array_sum($notas) / count($notas), 2);
    }

    private function extraerNotaJuradoTabla($registros, string $rol): ?float
    {
        if (!$registros || $registros->isEmpty()) {
            return null;
        }
        $filtrados = $registros->where('rol_evaluador', $rol);
        if ($filtrados->isEmpty()) {
            return null;
        }
        return round((float) $filtrados->avg('calificacion'), 2);
    }

    /**
     * Definición exacta de todos los instrumentos oficiales del PDF "Esquemas e Instrumentos de PST (enero 2018)".
     */
    public function catalogoCompleto(): array
    {
        return [
            // =====================================================================
            // 1. COMUNIDAD (PST I, II, III, IV) - Valor: 20%
            // =====================================================================
            [
                'codigo'                 => 'comunidad_pst1',
                'trayectos'              => [1],
                'actor'                  => 'comunidad',
                'actor_label'            => 'Comunidad',
                'titulo'                 => 'SOCIALIZACIÓN PROYECTO SOCIOTECNOLÓGICO I — COMUNIDAD',
                'subtitulo'              => 'Valor: 20% | Actor que evalúa: COMUNIDAD (Pág. 20)',
                'valor_porcentual'       => 20,
                'puntaje_max_grupal'     => 8,
                'puntaje_max_individual' => 12,
                'puntaje_max_total'      => 20,
                'es_autoevaluacion'      => false,
                'secciones_grupales'     => [
                    [
                        'codigo' => 'A',
                        'titulo' => 'A.- PERTINENCIA DEL EQUIPO DE TRABAJO',
                        'subtotal_max' => 2,
                        'items' => [
                            ['codigo' => 'A1', 'label' => 'El equipo de trabajo mantuvo un trabajo colaborativo antes, durante y después de la ejecución del proyecto', 'max' => 1],
                            ['codigo' => 'A2', 'label' => 'El equipo de trabajo presentó mejoras a los procesos presentes del proyecto', 'max' => 0.5],
                            ['codigo' => 'A3', 'label' => 'El equipo de trabajo le ha dado formación para el manejo de herramientas tecnológicas', 'max' => 0.5],
                        ],
                    ],
                    [
                        'codigo' => 'B',
                        'titulo' => 'B.- PLAN DE ALFABETIZACIÓN TECNOLÓGICA',
                        'subtotal_max' => 3,
                        'items' => [
                            ['codigo' => 'B1', 'label' => 'Se trabajó bajo software libre', 'max' => 1],
                            ['codigo' => 'B2', 'label' => 'Se concientizó sobre el porqué usar software libre', 'max' => 1],
                            ['codigo' => 'B3', 'label' => 'Se utilizaron estrategias de aprendizaje acorde al grupo de participantes presentes', 'max' => 0.5],
                            ['codigo' => 'B4', 'label' => 'Se respondieron de manera efectiva las preguntas formuladas por los participantes', 'max' => 0.5],
                        ],
                    ],
                    [
                        'codigo' => 'C',
                        'titulo' => 'C.- PERTINENCIA CON LA COMUNIDAD',
                        'subtotal_max' => 3,
                        'items' => [
                            ['codigo' => 'C1', 'label' => 'El proyecto socio tecnológico desarrollado da respuesta a la problemática planteada', 'max' => 1],
                            ['codigo' => 'C2', 'label' => 'Existe satisfacción por parte de la comunidad', 'max' => 1],
                            ['codigo' => 'C3', 'label' => 'Se evidencia la vinculación social, integración universidad – comunidad', 'max' => 1],
                        ],
                    ],
                ],
                'seccion_individual' => [
                    'codigo' => 'D',
                    'titulo' => 'D.- PERTINENCIA DEL ESTUDIANTE',
                    'nota_actor' => null,
                    'subtotal_max' => 12,
                    'items' => [
                        ['codigo' => 'D1', 'label' => 'Visitó en forma periódica a la comunidad', 'max' => 4],
                        ['codigo' => 'D2', 'label' => 'Presenta dominio en la ejecución (argumentación y presentación) del Proyecto', 'max' => 4],
                        ['codigo' => 'D3', 'label' => 'Demostró integración, cooperación, colaboración y trabajo en equipo', 'max' => 1],
                        ['codigo' => 'D4', 'label' => 'Respondió de manera efectiva las preguntas formuladas por los participantes', 'max' => 3],
                    ],
                ],
            ],

            [
                'codigo'                 => 'comunidad_pst2',
                'trayectos'              => [2],
                'actor'                  => 'comunidad',
                'actor_label'            => 'Comunidad',
                'titulo'                 => 'SOCIALIZACIÓN PROYECTO SOCIOTECNOLÓGICO II — COMUNIDAD',
                'subtitulo'              => 'Valor: 20% | Actor que evalúa: COMUNIDAD (Pág. 35)',
                'valor_porcentual'       => 20,
                'puntaje_max_grupal'     => 8,
                'puntaje_max_individual' => 12,
                'puntaje_max_total'      => 20,
                'es_autoevaluacion'      => false,
                'secciones_grupales'     => [
                    [
                        'codigo' => 'A',
                        'titulo' => 'A.- PERTINENCIA DEL EQUIPO DE TRABAJO',
                        'subtotal_max' => 2,
                        'items' => [
                            ['codigo' => 'A1', 'label' => 'El equipo de trabajo mantuvo un trabajo colaborativo antes, durante y después de la ejecución del proyecto', 'max' => 0.5],
                            ['codigo' => 'A2', 'label' => 'El equipo de trabajo presentó mejoras a los procesos presentes del proyecto', 'max' => 0.5],
                            ['codigo' => 'A3', 'label' => 'El equipo de trabajo le ha dado formación para el manejo del Software (Proyecto Socio Tecnológico)', 'max' => 1],
                        ],
                    ],
                    [
                        'codigo' => 'B',
                        'titulo' => 'B.- SOLUCIÓN TECNOLÓGICA',
                        'subtotal_max' => 3,
                        'items' => [
                            ['codigo' => 'B1', 'label' => 'El software se desarrolló bajo software libre', 'max' => 0.5],
                            ['codigo' => 'B2', 'label' => 'El software opera sin interrupciones', 'max' => 0.5],
                            ['codigo' => 'B3', 'label' => 'El software presenta los reportes y/o consultas solicitadas que satisfacen sus necesidades', 'max' => 1],
                            ['codigo' => 'B4', 'label' => 'El software va acompañado de su manual de usuario, del Software y de instalación', 'max' => 1],
                        ],
                    ],
                    [
                        'codigo' => 'C',
                        'titulo' => 'C.- PERTINENCIA CON LA COMUNIDAD',
                        'subtotal_max' => 3,
                        'items' => [
                            ['codigo' => 'C1', 'label' => 'El proyecto socio tecnológico desarrollado da respuesta a la problemática planteada', 'max' => 1],
                            ['codigo' => 'C2', 'label' => 'Existe satisfacción por parte de la comunidad', 'max' => 1],
                            ['codigo' => 'C3', 'label' => 'Se evidencia la vinculación social, integración universidad – comunidad', 'max' => 1],
                        ],
                    ],
                ],
                'seccion_individual' => [
                    'codigo' => 'D',
                    'titulo' => 'D.- PERTINENCIA DEL ESTUDIANTE',
                    'nota_actor' => null,
                    'subtotal_max' => 12,
                    'items' => [
                        ['codigo' => 'D1', 'label' => 'Visitó en forma periódica a la comunidad', 'max' => 2],
                        ['codigo' => 'D2', 'label' => 'Presenta dominio en la argumentación y presentación del Proyecto Socio Tecnológico', 'max' => 3],
                        ['codigo' => 'D3', 'label' => 'Demuestra dominio en la ejecución del proyecto', 'max' => 3],
                        ['codigo' => 'D4', 'label' => 'Demostró integración, cooperación, colaboración y trabajo en equipo', 'max' => 2],
                        ['codigo' => 'D5', 'label' => 'Se evidencia su aporte tangible y significativo a la construcción del Proyecto Socio Tecnológico', 'max' => 2],
                    ],
                ],
            ],

            [
                'codigo'                 => 'comunidad_pst3',
                'trayectos'              => [3],
                'actor'                  => 'comunidad',
                'actor_label'            => 'Comunidad',
                'titulo'                 => 'SOCIALIZACIÓN PROYECTO SOCIOTECNOLÓGICO III — COMUNIDAD',
                'subtitulo'              => 'Valor: 20% | Actor que evalúa: COMUNIDAD (Pág. 38)',
                'valor_porcentual'       => 20,
                'puntaje_max_grupal'     => 8,
                'puntaje_max_individual' => 12,
                'puntaje_max_total'      => 20,
                'es_autoevaluacion'      => false,
                'secciones_grupales'     => [
                    [
                        'codigo' => 'A',
                        'titulo' => 'A.- PERTINENCIA DEL EQUIPO DE TRABAJO',
                        'subtotal_max' => 2,
                        'items' => [
                            ['codigo' => 'A1', 'label' => 'El equipo de trabajo mantuvo un trabajo colaborativo antes, durante y después de la ejecución del proyecto', 'max' => 0.5],
                            ['codigo' => 'A2', 'label' => 'El equipo de trabajo presentó mejoras a los procesos presentes del proyecto', 'max' => 0.5],
                            ['codigo' => 'A3', 'label' => 'El equipo de trabajo le ha dado formación para el manejo del Software (Proyecto)', 'max' => 1],
                        ],
                    ],
                    [
                        'codigo' => 'B',
                        'titulo' => 'B.- SOLUCIÓN TECNOLÓGICA',
                        'subtotal_max' => 3,
                        'items' => [
                            ['codigo' => 'B1', 'label' => 'El software se desarrolló bajo software libre', 'max' => 0.5],
                            ['codigo' => 'B2', 'label' => 'El software opera sin interrupciones', 'max' => 1],
                            ['codigo' => 'B3', 'label' => 'El software presenta los reportes y/o consultas solicitadas', 'max' => 1],
                            ['codigo' => 'B4', 'label' => 'El software va acompañado de su manual de usuario y de sistema', 'max' => 0.5],
                        ],
                    ],
                    [
                        'codigo' => 'C',
                        'titulo' => 'C.- PERTINENCIA CON LA COMUNIDAD',
                        'subtotal_max' => 3,
                        'items' => [
                            ['codigo' => 'C1', 'label' => 'El proyecto socio tecnológico desarrollado da respuesta a la problemática planteada', 'max' => 1],
                            ['codigo' => 'C2', 'label' => 'Existe satisfacción por parte de la comunidad', 'max' => 1],
                            ['codigo' => 'C3', 'label' => 'Se evidencia la vinculación social, integración universidad – comunidad', 'max' => 1],
                        ],
                    ],
                ],
                'seccion_individual' => [
                    'codigo' => 'D',
                    'titulo' => 'D.- PERTINENCIA DEL ESTUDIANTE',
                    'nota_actor' => null,
                    'subtotal_max' => 12,
                    'items' => [
                        ['codigo' => 'D1', 'label' => 'Visitó en forma periódica a la comunidad', 'max' => 2],
                        ['codigo' => 'D2', 'label' => 'Presenta dominio en la argumentación y presentación del Proyecto', 'max' => 3],
                        ['codigo' => 'D3', 'label' => 'Demuestra dominio en la ejecución del proyecto', 'max' => 3],
                        ['codigo' => 'D4', 'label' => 'Demostró integración, cooperación, colaboración y trabajo en equipo', 'max' => 2],
                        ['codigo' => 'D5', 'label' => 'Acepta con responsabilidad y positivamente las observaciones realizadas', 'max' => 2],
                    ],
                ],
            ],

            [
                'codigo'                 => 'comunidad_pst4',
                'trayectos'              => [4],
                'actor'                  => 'comunidad',
                'actor_label'            => 'Comunidad',
                'titulo'                 => 'SOCIALIZACIÓN PROYECTO SOCIOTECNOLÓGICO IV — COMUNIDAD',
                'subtitulo'              => 'Valor: 20% | Actor que evalúa: COMUNIDAD (Pág. 46)',
                'valor_porcentual'       => 20,
                'puntaje_max_grupal'     => 10,
                'puntaje_max_individual' => 10,
                'puntaje_max_total'      => 20,
                'es_autoevaluacion'      => false,
                'secciones_grupales'     => [
                    [
                        'codigo' => 'A',
                        'titulo' => 'A.- PERTINENCIA DEL EQUIPO DE TRABAJO',
                        'subtotal_max' => 2,
                        'items' => [
                            ['codigo' => 'A1', 'label' => 'Presentó mejoras en los procesos con la implementación del software', 'max' => 0.5],
                            ['codigo' => 'A2', 'label' => 'Le ha dado la formación para el manejo del Software', 'max' => 0.5],
                            ['codigo' => 'A3', 'label' => 'Aplicó las pruebas pertinentes al software', 'max' => 0.5],
                            ['codigo' => 'A4', 'label' => 'Corrigió los errores arrojados en las pruebas del software', 'max' => 0.5],
                        ],
                    ],
                    [
                        'codigo' => 'B',
                        'titulo' => 'B.- SOLUCIÓN TECNOLÓGICA',
                        'subtotal_max' => 3,
                        'items' => [
                            ['codigo' => 'B1', 'label' => 'El software opera sin interrupciones', 'max' => 1],
                            ['codigo' => 'B2', 'label' => 'El software presenta los reportes y/o consultas solicitadas', 'max' => 1],
                            ['codigo' => 'B3', 'label' => 'El software va acompañado de los manuales (usuario, instalación, sistema, normas y procedimientos, políticas y estándares de seguridad informática físicas y lógicas)', 'max' => 1],
                        ],
                    ],
                    [
                        'codigo' => 'C',
                        'titulo' => 'C.- PERTINENCIA CON LA COMUNIDAD',
                        'subtotal_max' => 5,
                        'items' => [
                            ['codigo' => 'C1', 'label' => 'Se encuentra el software implementado en la comunidad', 'max' => 2],
                            ['codigo' => 'C2', 'label' => 'Existe satisfacción por parte de la comunidad', 'max' => 2],
                            ['codigo' => 'C3', 'label' => 'Se evidencia la vinculación social, integración universidad – comunidad', 'max' => 1],
                        ],
                    ],
                ],
                'seccion_individual' => [
                    'codigo' => 'D',
                    'titulo' => 'D.- PERTINENCIA DEL ESTUDIANTE',
                    'nota_actor' => null,
                    'subtotal_max' => 10,
                    'items' => [
                        ['codigo' => 'D1', 'label' => 'Visitó en forma periódica a la comunidad', 'max' => 2],
                        ['codigo' => 'D2', 'label' => 'Presenta dominio en la argumentación y presentación del Proyecto', 'max' => 2],
                        ['codigo' => 'D3', 'label' => 'Demuestra dominio en la ejecución del proyecto', 'max' => 2],
                        ['codigo' => 'D4', 'label' => 'Demostró integración, cooperación, colaboración y trabajo en equipo', 'max' => 2],
                        ['codigo' => 'D5', 'label' => 'Acepta con responsabilidad y positivamente las observaciones realizadas', 'max' => 2],
                    ],
                ],
            ],

            // =====================================================================
            // 2. JURADO / INSTITUCIÓN (PST I soporte técnico; PST II, III, IV)
            // =====================================================================
            [
                'codigo'                 => 'jurado_pst1',
                'trayectos'              => [1],
                'actor'                  => 'jurado',
                'actor_label'            => 'Jurado / Institución',
                'titulo'                 => 'SOPORTE TÉCNICO A USUARIOS Y EQUIPOS — PST I',
                'subtitulo'              => 'Valor: 30% | Evaluador Institucional / Arquitectura del Computador (Pág. 22)',
                'valor_porcentual'       => 30,
                'puntaje_max_grupal'     => 18,
                'puntaje_max_individual' => 12,
                'puntaje_max_total'      => 30,
                'es_autoevaluacion'      => false,
                'secciones_grupales'     => [
                    [
                        'codigo' => 'A',
                        'titulo' => 'A.- RECONOCIMIENTO DE DISPOSITIVOS',
                        'subtotal_max' => 2,
                        'items' => [
                            ['codigo' => 'A1', 'label' => 'Entrada', 'max' => 0.5],
                            ['codigo' => 'A2', 'label' => 'Salida', 'max' => 0.5],
                            ['codigo' => 'A3', 'label' => 'Almacenamiento', 'max' => 0.5],
                            ['codigo' => 'A4', 'label' => 'Proceso', 'max' => 0.5],
                        ],
                    ],
                    [
                        'codigo' => 'B',
                        'titulo' => 'B.- DESENSAMBLAJE Y ENSAMBLAJE DEL COMPUTADOR',
                        'subtotal_max' => 4,
                        'items' => [
                            ['codigo' => 'B1', 'label' => 'Tarjeta madre', 'max' => 1],
                            ['codigo' => 'B2', 'label' => 'Fuente de Poder', 'max' => 1],
                            ['codigo' => 'B3', 'label' => 'Memorias', 'max' => 1],
                            ['codigo' => 'B4', 'label' => 'Almacenamiento secundario', 'max' => 1],
                        ],
                    ],
                    [
                        'codigo' => 'C',
                        'titulo' => 'C.- MANTENIMIENTO PREVENTIVO Y CORRECTIVO',
                        'subtotal_max' => 9,
                        'items' => [
                            ['codigo' => 'C1', 'label' => 'Localización de Fallas de Hardware', 'max' => 2],
                            ['codigo' => 'C2', 'label' => 'Localización de Fallas de Software', 'max' => 2],
                            ['codigo' => 'C3', 'label' => 'Correcciones de Fallas de Hardware', 'max' => 2],
                            ['codigo' => 'C4', 'label' => 'Correcciones de Fallas de Software', 'max' => 2],
                            ['codigo' => 'C5', 'label' => 'Informe Técnico (redacción y ortografía, uso correcto del lenguaje técnico)', 'max' => 1],
                        ],
                    ],
                    [
                        'codigo' => 'D',
                        'titulo' => 'D.- INSTALACIÓN DE SOFTWARE',
                        'subtotal_max' => 3,
                        'items' => [
                            ['codigo' => 'D1', 'label' => 'Sistemas Operativos', 'max' => 1],
                            ['codigo' => 'D2', 'label' => 'Actualización', 'max' => 1],
                            ['codigo' => 'D3', 'label' => 'Aplicaciones', 'max' => 1],
                        ],
                    ],
                ],
                'seccion_individual' => [
                    'codigo' => 'E',
                    'titulo' => 'D.- PERTINENCIA DEL ESTUDIANTE',
                    'nota_actor' => null,
                    'subtotal_max' => 12,
                    'items' => [
                        ['codigo' => 'E1', 'label' => 'Demostró interés durante el desarrollo de la Fase de soporte técnico', 'max' => 1],
                        ['codigo' => 'E2', 'label' => 'Dominio en la argumentación y presentación de las fases del soporte técnico', 'max' => 5],
                        ['codigo' => 'E3', 'label' => 'Demuestra dominio durante la ejecución del soporte técnico', 'max' => 5],
                        ['codigo' => 'E4', 'label' => 'Demostró integración, cooperación, colaboración y trabajo en equipo', 'max' => 1],
                    ],
                ],
            ],

            [
                'codigo'                 => 'jurado_pst2',
                'trayectos'              => [2],
                'actor'                  => 'jurado',
                'actor_label'            => 'Jurado / Institución',
                'titulo'                 => 'SOCIALIZACIÓN PROYECTO SOCIOTECNOLÓGICO II — INSTITUCIÓN',
                'subtitulo'              => 'Valor: 30% | Actor que evalúa: REPRESENTANTE INSTITUCIONAL / JURADO (Pág. 34)',
                'valor_porcentual'       => 30,
                'puntaje_max_grupal'     => 15,
                'puntaje_max_individual' => 15,
                'puntaje_max_total'      => 30,
                'es_autoevaluacion'      => false,
                'secciones_grupales'     => [
                    [
                        'codigo' => 'A',
                        'titulo' => 'A.- DEMOSTRACIÓN DE OPERACIÓN',
                        'subtotal_max' => 5,
                        'items' => [
                            ['codigo' => 'A1', 'label' => 'Se describe el procedimiento para operar el software', 'max' => 2.5],
                            ['codigo' => 'A2', 'label' => 'El software opera sin presentar fallas durante su demostración', 'max' => 2.5],
                        ],
                    ],
                    [
                        'codigo' => 'B',
                        'titulo' => 'B.- SOLUCIÓN TECNOLÓGICA',
                        'subtotal_max' => 5,
                        'items' => [
                            ['codigo' => 'B1', 'label' => 'Interfaz', 'max' => 1],
                            ['codigo' => 'B2', 'label' => 'Gestión de la Aplicación', 'max' => 1],
                            ['codigo' => 'B3', 'label' => 'Reportes y consultas', 'max' => 1],
                            ['codigo' => 'B4', 'label' => 'Entorno de desarrollo y funcionamiento', 'max' => 1],
                            ['codigo' => 'B5', 'label' => 'Manuales de Usuarios y Sistemas', 'max' => 1],
                        ],
                    ],
                    [
                        'codigo' => 'C',
                        'titulo' => 'C.- PERTINENCIA CON LA COMUNIDAD',
                        'subtotal_max' => 5,
                        'items' => [
                            ['codigo' => 'C1', 'label' => 'Se evidencia la satisfacción por parte de la comunidad', 'max' => 2.5],
                            ['codigo' => 'C2', 'label' => 'Se evidencia la vinculación social, integración universidad – comunidad', 'max' => 2.5],
                        ],
                    ],
                ],
                'seccion_individual' => [
                    'codigo' => 'D',
                    'titulo' => 'D.- PERTINENCIA DEL ESTUDIANTE',
                    'nota_actor' => 'Nota oficial del instrumento (Pág. 34): Solo para ser llenado por el docente de la unidad curricular Proyecto Socio Tecnológico.',
                    'subtotal_max' => 15,
                    'items' => [
                        ['codigo' => 'D1', 'label' => 'La explicación del expositor está fundamentada teóricamente', 'max' => 4],
                        ['codigo' => 'D2', 'label' => 'Presenta dominio en la argumentación y presentación del Proyecto', 'max' => 4],
                        ['codigo' => 'D3', 'label' => 'Demuestra dominio en la ejecución del proyecto', 'max' => 4],
                        ['codigo' => 'D4', 'label' => 'Demostró integración, cooperación, colaboración y trabajo en equipo', 'max' => 2],
                        ['codigo' => 'D5', 'label' => 'Acepta con responsabilidad y positivamente las observaciones realizadas', 'max' => 1],
                    ],
                ],
            ],

            [
                'codigo'                 => 'jurado_pst3',
                'trayectos'              => [3],
                'actor'                  => 'jurado',
                'actor_label'            => 'Jurado / Institución',
                'titulo'                 => 'SOCIALIZACIÓN PROYECTO SOCIOTECNOLÓGICO III — INSTITUCIÓN',
                'subtitulo'              => 'Valor: 30% | Actor que evalúa: REPRESENTANTE INSTITUCIONAL / JURADO (Pág. 39)',
                'valor_porcentual'       => 30,
                'puntaje_max_grupal'     => 15,
                'puntaje_max_individual' => 15,
                'puntaje_max_total'      => 30,
                'es_autoevaluacion'      => false,
                'secciones_grupales'     => [
                    [
                        'codigo' => 'A',
                        'titulo' => 'A.- DEMOSTRACIÓN DE OPERACIÓN',
                        'subtotal_max' => 5,
                        'items' => [
                            ['codigo' => 'A1', 'label' => 'Se describe el procedimiento para operar el software', 'max' => 2.5],
                            ['codigo' => 'A2', 'label' => 'El software opera sin presentar fallas durante su demostración', 'max' => 2.5],
                        ],
                    ],
                    [
                        'codigo' => 'B',
                        'titulo' => 'B.- SOLUCIÓN TECNOLÓGICA',
                        'subtotal_max' => 5,
                        'items' => [
                            ['codigo' => 'B1', 'label' => 'Interfaz', 'max' => 1],
                            ['codigo' => 'B2', 'label' => 'Gestión de la Aplicación', 'max' => 1],
                            ['codigo' => 'B3', 'label' => 'Reportes y consultas', 'max' => 1],
                            ['codigo' => 'B4', 'label' => 'Entorno de desarrollo y funcionamiento', 'max' => 1],
                            ['codigo' => 'B5', 'label' => 'Manuales de Usuarios y Sistemas', 'max' => 1],
                        ],
                    ],
                    [
                        'codigo' => 'C',
                        'titulo' => 'C.- PERTINENCIA CON LA COMUNIDAD',
                        'subtotal_max' => 5,
                        'items' => [
                            ['codigo' => 'C1', 'label' => 'Se evidencia la satisfacción por parte de la comunidad', 'max' => 2.5],
                            ['codigo' => 'C2', 'label' => 'Se evidencia la vinculación social, integración universidad – comunidad', 'max' => 2.5],
                        ],
                    ],
                ],
                'seccion_individual' => [
                    'codigo' => 'D',
                    'titulo' => 'D.- PERTINENCIA DEL ESTUDIANTE',
                    'nota_actor' => 'Nota oficial del instrumento (Pág. 39): Solo para ser llenado por el docente de la unidad curricular Proyecto Socio Tecnológico III.',
                    'subtotal_max' => 15,
                    'items' => [
                        ['codigo' => 'D1', 'label' => 'La explicación del expositor está fundamentada teóricamente', 'max' => 4],
                        ['codigo' => 'D2', 'label' => 'Presenta dominio en la argumentación y presentación del Proyecto', 'max' => 4],
                        ['codigo' => 'D3', 'label' => 'Demuestra dominio en la ejecución del proyecto', 'max' => 4],
                        ['codigo' => 'D4', 'label' => 'Demostró integración, cooperación, colaboración y trabajo en equipo', 'max' => 2],
                        ['codigo' => 'D5', 'label' => 'Acepta con responsabilidad y positivamente las observaciones realizadas', 'max' => 1],
                    ],
                ],
            ],

            [
                'codigo'                 => 'jurado_pst4',
                'trayectos'              => [4],
                'actor'                  => 'jurado',
                'actor_label'            => 'Jurado / Institución',
                'titulo'                 => 'SOCIALIZACIÓN PROYECTO SOCIOTECNOLÓGICO IV — INSTITUCIÓN',
                'subtitulo'              => 'Valor: 15 pts (Ponderación Institucional 30%) | Actor: JURADO / INSTITUCIÓN (Pág. 47)',
                'valor_porcentual'       => 30,
                'puntaje_max_grupal'     => 10,
                'puntaje_max_individual' => 5,
                'puntaje_max_total'      => 15,
                'es_autoevaluacion'      => false,
                'secciones_grupales'     => [
                    [
                        'codigo' => 'A',
                        'titulo' => 'A.- INTERFAZ',
                        'subtotal_max' => 1,
                        'items' => [
                            ['codigo' => 'A1', 'label' => 'Cuenta con colores adecuados y agradables a la percepción del usuario (Tipo de letra, Menú y Formulario)', 'max' => 0.25],
                            ['codigo' => 'A2', 'label' => 'Presenta ayuda en Línea', 'max' => 0.5],
                            ['codigo' => 'A3', 'label' => 'Despliega mensaje Interactivo', 'max' => 0.25],
                        ],
                    ],
                    [
                        'codigo' => 'B',
                        'titulo' => 'B.- SEGURIDAD',
                        'subtotal_max' => 2.5,
                        'items' => [
                            ['codigo' => 'B1', 'label' => 'Cuenta con los estándares de seguridad necesarios para el Control Acceso', 'max' => 1],
                            ['codigo' => 'B2', 'label' => 'Cuenta con un módulo para la asignación de Roles y Responsabilidades dinámicos', 'max' => 0.5],
                            ['codigo' => 'B3', 'label' => 'Cuenta con una bitácora como parte de seguridad del sistema', 'max' => 1],
                        ],
                    ],
                    [
                        'codigo' => 'C',
                        'titulo' => 'C.- GESTIÓN DE LA APLICACIÓN',
                        'subtotal_max' => 1.5,
                        'items' => [
                            ['codigo' => 'C1', 'label' => 'Opera sin Interrupciones', 'max' => 0.5],
                            ['codigo' => 'C2', 'label' => 'Los maestros y transacciones gestionan las validaciones pertinentes', 'max' => 0.25],
                            ['codigo' => 'C3', 'label' => 'Cumple con las funciones y características específicas como parte del modelo de requerimiento', 'max' => 0.25],
                            ['codigo' => 'C4', 'label' => 'Presenta transacciones significativas', 'max' => 0.25],
                            ['codigo' => 'C5', 'label' => 'La base de datos genera información oportuna', 'max' => 0.25],
                        ],
                    ],
                    [
                        'codigo' => 'D',
                        'titulo' => 'D.- REPORTES Y CONSULTAS',
                        'subtotal_max' => 2.5,
                        'items' => [
                            ['codigo' => 'D1', 'label' => 'El formato presenta encabezado, pie de página y numeración', 'max' => 0.25],
                            ['codigo' => 'D2', 'label' => 'Presenta listados de Maestros', 'max' => 0.25],
                            ['codigo' => 'D3', 'label' => 'Presenta reportes y consultas significativas', 'max' => 1],
                            ['codigo' => 'D4', 'label' => 'Presenta Reportes estadísticos en los principales procesos', 'max' => 1],
                        ],
                    ],
                    [
                        'codigo' => 'E',
                        'titulo' => 'E.- IMPLANTACIÓN',
                        'subtotal_max' => 2.5,
                        'items' => [
                            ['codigo' => 'E1', 'label' => 'Opera Multiusuario', 'max' => 0.5],
                            ['codigo' => 'E2', 'label' => 'Se encuentra instalado en el servidor de la Comunidad', 'max' => 1],
                            ['codigo' => 'E3', 'label' => 'Se evidencian las pruebas de implantación y aceptación del software', 'max' => 0.5],
                            ['codigo' => 'E4', 'label' => 'Manuales de Usuario y Sistema', 'max' => 0.5],
                        ],
                    ],
                ],
                'seccion_individual' => [
                    'codigo' => 'F',
                    'titulo' => 'F.- PERTINENCIA DEL ESTUDIANTE',
                    'nota_actor' => null,
                    'subtotal_max' => 5,
                    'items' => [
                        ['codigo' => 'F1', 'label' => 'La explicación del expositor está fundamentada teóricamente', 'max' => 1],
                        ['codigo' => 'F2', 'label' => 'Presenta dominio en la argumentación y presentación del Proyecto', 'max' => 1.5],
                        ['codigo' => 'F3', 'label' => 'Demuestra dominio en la ejecución del proyecto', 'max' => 1.5],
                        ['codigo' => 'F4', 'label' => 'Demostró integración, cooperación, colaboración y trabajo en equipo', 'max' => 1],
                    ],
                ],
            ],

            // =====================================================================
            // 3. DOCENTE DE PST (Instrumentos Oficiales de Cierre por Trayecto)
            // =====================================================================
            [
                'codigo'                 => 'docente_alfabetizacion_pst1',
                'trayectos'              => [1],
                'actor'                  => 'docente_proyecto',
                'actor_label'            => 'Docente de PST',
                'titulo'                 => 'ALFABETIZACIÓN TECNOLÓGICA: PROYECTO SOCIOTECNOLÓGICO I',
                'subtitulo'              => 'Valor: 10% | Actor que evalúa: DOCENTE DE PST I (Pág. 21)',
                'valor_porcentual'       => 10,
                'puntaje_max_grupal'     => 4,
                'puntaje_max_individual' => 6,
                'puntaje_max_total'      => 10,
                'es_autoevaluacion'      => false,
                'secciones_grupales'     => [
                    [
                        'codigo' => 'A',
                        'titulo' => 'A.- MEDIOS Y/O MATERIALES DE APOYO',
                        'subtotal_max' => 4,
                        'items' => [
                            ['codigo' => 'A1', 'label' => 'Uso de material de apoyo digital (guías, tríptico, díptico, folleto, entre otros)', 'max' => 2],
                            ['codigo' => 'A2', 'label' => 'Material de apoyo (claros, organizados, buen texto, entre otros)', 'max' => 1],
                            ['codigo' => 'A3', 'label' => 'Uso de medios (pizarra, marcador, tiza, computador, proyector, papelógrafo, rotafolios, maquetas, carteleras, entre otros)', 'max' => 1],
                        ],
                    ],
                ],
                'seccion_individual' => [
                    'codigo' => 'B',
                    'titulo' => 'B.- PERTINENCIA DEL ESTUDIANTE (Solo Docente de PST I)',
                    'nota_actor' => 'Solo para ser llenado por el docente de la unidad curricular Proyecto Socio Tecnológico I.',
                    'subtotal_max' => 6,
                    'items' => [
                        ['codigo' => 'B1', 'label' => 'Asistió puntualmente a los encuentros de la Alfabetización', 'max' => 1],
                        ['codigo' => 'B2', 'label' => 'Acepta con responsabilidad y positivamente las observaciones realizadas', 'max' => 1],
                        ['codigo' => 'B3', 'label' => 'Uso del tiempo, creatividad y capacidad de síntesis al expresar sus aportes', 'max' => 1],
                        ['codigo' => 'B4', 'label' => 'Seguridad, dominio del grupo y del tema presentado', 'max' => 1],
                        ['codigo' => 'B5', 'label' => '¿Usó alguna estrategia para captar la atención del grupo?', 'max' => 0.5],
                        ['codigo' => 'B6', 'label' => 'Tono de voz adecuado, calidad, fluidez y buen uso de las palabras', 'max' => 0.5],
                        ['codigo' => 'B7', 'label' => 'Habilidad para responder a las interrogantes realizadas por el auditorio', 'max' => 1],
                    ],
                ],
            ],

            [
                'codigo'                 => 'docente_informe_pst1',
                'trayectos'              => [1],
                'actor'                  => 'docente_proyecto',
                'actor_label'            => 'Docente de PST',
                'titulo'                 => 'EVALUACIÓN DEL INFORME TÉCNICO DE PROYECTO SOCIOTECNOLÓGICO I',
                'subtitulo'              => 'Valor: 20% | Actor que evalúa: DOCENTE DE PST I (Pág. 25)',
                'valor_porcentual'       => 20,
                'puntaje_max_grupal'     => 10,
                'puntaje_max_individual' => 0,
                'puntaje_max_total'      => 10,
                'es_autoevaluacion'      => false,
                'secciones_grupales'     => [
                    [
                        'codigo' => 'A',
                        'titulo' => 'A.- ORGANIZACIÓN GENERAL DEL INFORME TÉCNICO',
                        'subtotal_max' => 0.5,
                        'items' => [
                            ['codigo' => 'A1', 'label' => 'Portada: logos, organización de los participantes, tutor, docente de PST, fecha, título del proyecto', 'max' => 0.25],
                            ['codigo' => 'A2', 'label' => 'Calidad de la organización interna del proyecto – Cumple con el esquema de PST – I y lineamientos vigentes', 'max' => 0.25],
                        ],
                    ],
                    [
                        'codigo' => 'B',
                        'titulo' => 'B.- DISTRIBUCIÓN DEL INFORME TÉCNICO',
                        'subtotal_max' => 4,
                        'items' => [
                            ['codigo' => 'B1', 'label' => 'I. Presentación: debe contener una página en español, y una página con la traducción al inglés', 'max' => 0.5],
                            ['codigo' => 'B2', 'label' => 'II. Introducción: coherente, clara, sencilla, y que muestre la estructuración del informe', 'max' => 0.5],
                            ['codigo' => 'B3', 'label' => 'III. Diagnóstico: metodología participativa, sistematización y análisis estadístico social', 'max' => 0.5],
                            ['codigo' => 'B4', 'label' => 'IV. Planificación de las fases del Proyecto: contexto teórico del EML y matriz de planificación', 'max' => 0.5],
                            ['codigo' => 'B5', 'label' => 'V. Resultados y Conclusiones: muestra claramente los resultados y conclusiones del proyecto', 'max' => 0.5],
                            ['codigo' => 'B6', 'label' => 'VI. Glosario de Términos', 'max' => 0.5],
                            ['codigo' => 'B7', 'label' => 'VII. Referencias Bibliográficas recientes', 'max' => 0.5],
                            ['codigo' => 'B8', 'label' => 'VIII. Evidencias o Anexos: actas, asistencias, fotografías, documentación', 'max' => 0.5],
                        ],
                    ],
                    [
                        'codigo' => 'C',
                        'titulo' => 'C.- PLANIFICACIÓN DE LAS FASES DEL PROYECTO',
                        'subtotal_max' => 4.5,
                        'items' => [
                            ['codigo' => 'C1', 'label' => 'Fase I: Muestra claramente el inventario y/o peinado de la comunidad', 'max' => 0.5],
                            ['codigo' => 'C2', 'label' => 'Fase II: Jerarquiza y prioriza los problemas y explica los criterios empleados', 'max' => 0.5],
                            ['codigo' => 'C3', 'label' => 'Fase II (cont.): Presenta Árbol del Problema o Matriz FODA producto de análisis previo', 'max' => 0.5],
                            ['codigo' => 'C4', 'label' => 'Fase III: Presenta Árbol de Objetivos y alternativa de solución', 'max' => 0.5],
                            ['codigo' => 'C5', 'label' => 'Fase IV: Redacción y presentación lógica de la intencionalidad del proyecto (general y específicos)', 'max' => 0.5],
                            ['codigo' => 'C6', 'label' => 'Fase V: Muestra Plan de Acción y Cronograma del Proyecto', 'max' => 0.5],
                            ['codigo' => 'C7', 'label' => 'Fase VI: Presenta el proceso de ejecución del PST I', 'max' => 1],
                            ['codigo' => 'C8', 'label' => 'Fase VII: Presenta Valoración de resultados a través de la Matriz de Seguimiento y Evaluación', 'max' => 0.5],
                        ],
                    ],
                    [
                        'codigo' => 'D',
                        'titulo' => 'D.- EL PRODUCTO PRESENTA',
                        'subtotal_max' => 1,
                        'items' => [
                            ['codigo' => 'D1', 'label' => 'Planificación para el Plan de Alfabetización Tecnológica', 'max' => 0.25],
                            ['codigo' => 'D2', 'label' => 'Módulo y/o material didáctico (guías, videos) para el Plan de Alfabetización Tecnológica', 'max' => 0.25],
                            ['codigo' => 'D3', 'label' => 'Presenta Planificación para el Soporte Técnico a equipos y usuarios', 'max' => 0.25],
                            ['codigo' => 'D4', 'label' => 'Presenta módulo y/o material didáctico para el Soporte Técnico a equipos y usuarios', 'max' => 0.25],
                        ],
                    ],
                ],
                'seccion_individual' => null,
            ],

            [
                'codigo'                 => 'docente_informe_pst23',
                'trayectos'              => [2, 3],
                'actor'                  => 'docente_proyecto',
                'actor_label'            => 'Docente de PST',
                'titulo'                 => 'EVALUACIÓN INFORME TÉCNICO PROYECTO SOCIO TECNOLÓGICO II / III',
                'subtitulo'              => 'Actor que evalúa: DOCENTE DE PST (Págs. 32–33 | Escala 20 pts)',
                'valor_porcentual'       => 25,
                'puntaje_max_grupal'     => 20,
                'puntaje_max_individual' => 0,
                'puntaje_max_total'      => 20,
                'es_autoevaluacion'      => false,
                'secciones_grupales'     => [
                    [
                        'codigo' => 'LG',
                        'titulo' => 'LINEAMIENTOS GENERALES',
                        'subtotal_max' => 1.5,
                        'items' => [
                            ['codigo' => 'LG1', 'label' => 'Portada, Registro/Licencia Creative Commons, Presentación (ES/EN), Cartas, Índice, Introducción e Impacto Social cuantitativo y cualitativo', 'max' => 1.5],
                        ],
                    ],
                    [
                        'codigo' => 'F1',
                        'titulo' => 'FASE I',
                        'subtotal_max' => 5.5,
                        'items' => [
                            ['codigo' => 'F1_1', 'label' => 'Planificación del Proyecto: equipos, asignación de roles/responsabilidades y cronograma', 'max' => 0.5],
                            ['codigo' => 'F1_2', 'label' => 'Descripción y Abordaje de la Comunidad + estudio de factibilidad', 'max' => 1.5],
                            ['codigo' => 'F1_3', 'label' => 'Modelo del Negocio: Nombre, objetivos estratégicos y especificación de los procesos', 'max' => 1],
                            ['codigo' => 'F1_4', 'label' => 'Necesidad Tecnológica: Modelo de Análisis, Casos de Uso, Diagrama de Actividad, Formulación del Problema, objetivos y justificación', 'max' => 1.5],
                            ['codigo' => 'F1_5', 'label' => 'Presenta la Reflexión Crítica de la Fase I', 'max' => 1],
                        ],
                    ],
                    [
                        'codigo' => 'F2',
                        'titulo' => 'FASE II',
                        'subtotal_max' => 5.5,
                        'items' => [
                            ['codigo' => 'F2_1', 'label' => 'Especificación de Requerimientos Funcionales y No Funcionales + Diagrama de Caso de Uso del Software', 'max' => 1.5],
                            ['codigo' => 'F2_2', 'label' => 'Visión del Software: Presenta descripción clara de la visión del software', 'max' => 1],
                            ['codigo' => 'F2_3', 'label' => 'Diseño: Nombre, alcance, metodología, Diagrama de Objeto/Clase, Modelo E/R y Diccionario, Mapa de Navegación, Interfaz, Componentes y Despliegue', 'max' => 2],
                            ['codigo' => 'F2_4', 'label' => 'Presenta la Reflexión Crítica de la Fase II', 'max' => 1],
                        ],
                    ],
                    [
                        'codigo' => 'F3',
                        'titulo' => 'FASE III — IMPLANTACIÓN, PRUEBAS Y OPTIMIZACIÓN',
                        'subtotal_max' => 3,
                        'items' => [
                            ['codigo' => 'F3_1', 'label' => 'Detección y corrección de errores del proyecto (Planificación de pruebas, Casos de prueba y Resultados)', 'max' => 2],
                            ['codigo' => 'F3_2', 'label' => 'Presenta la Reflexión Crítica de la Fase III', 'max' => 1],
                        ],
                    ],
                    [
                        'codigo' => 'F4',
                        'titulo' => 'FASE IV — RESULTADOS, LOGROS Y ANEXOS',
                        'subtotal_max' => 4.5,
                        'items' => [
                            ['codigo' => 'F4_1', 'label' => 'Resultados y Logros: Diagrama Lógico y Físico de la Red + Factores de Riesgos', 'max' => 2],
                            ['codigo' => 'F4_2', 'label' => 'Presenta la Reflexión Crítica de la Fase IV', 'max' => 1],
                            ['codigo' => 'F4_3', 'label' => 'Recomendaciones, Glosario, Referencias Bibliográficas, Anexos e Instrumentos de Evaluación y Evidencias', 'max' => 1.5],
                        ],
                    ],
                ],
                'seccion_individual' => null,
            ],

            [
                'codigo'                 => 'docente_pertinencia_pst23',
                'trayectos'              => [2, 3],
                'actor'                  => 'docente_proyecto',
                'actor_label'            => 'Docente de PST',
                'titulo'                 => 'SECCIÓN D (INSTITUCIÓN): PERTINENCIA DEL ESTUDIANTE — DOCENTE PST II / III',
                'subtitulo'              => 'Solo para ser llenado por el Docente de PST durante la Socialización (Págs. 34 y 39 | 15 pts)',
                'valor_porcentual'       => 15,
                'puntaje_max_grupal'     => 0,
                'puntaje_max_individual' => 15,
                'puntaje_max_total'      => 15,
                'es_autoevaluacion'      => false,
                'secciones_grupales'     => [],
                'seccion_individual' => [
                    'codigo' => 'D',
                    'titulo' => 'D.- PERTINENCIA DEL ESTUDIANTE (Solo Docente PST)',
                    'nota_actor' => 'Sección D del instrumento oficial de Institución (Págs. 34 y 39): evaluación individual exclusiva del Docente de PST.',
                    'subtotal_max' => 15,
                    'items' => [
                        ['codigo' => 'D1', 'label' => 'La explicación del expositor está fundamentada teóricamente', 'max' => 4],
                        ['codigo' => 'D2', 'label' => 'Presenta dominio en la argumentación y presentación del Proyecto', 'max' => 4],
                        ['codigo' => 'D3', 'label' => 'Demuestra dominio en la ejecución del proyecto', 'max' => 4],
                        ['codigo' => 'D4', 'label' => 'Demostró integración, cooperación, colaboración y trabajo en equipo', 'max' => 2],
                        ['codigo' => 'D5', 'label' => 'Acepta con responsabilidad y positivamente las observaciones realizadas', 'max' => 1],
                    ],
                ],
            ],

            [
                'codigo'                 => 'docente_informe_pst4',
                'trayectos'              => [4],
                'actor'                  => 'docente_proyecto',
                'actor_label'            => 'Docente de PST',
                'titulo'                 => 'EVALUACIÓN INFORME ESCRITO PROYECTO SOCIO TECNOLÓGICO IV',
                'subtitulo'              => 'Actor que evalúa: DOCENTE DE PST IV (Págs. 48–49 | 20 pts)',
                'valor_porcentual'       => 25,
                'puntaje_max_grupal'     => 20,
                'puntaje_max_individual' => 0,
                'puntaje_max_total'      => 20,
                'es_autoevaluacion'      => false,
                'secciones_grupales'     => [
                    [
                        'codigo' => 'A',
                        'titulo' => 'A.- ORGANIZACIÓN GENERAL DEL INFORME TÉCNICO',
                        'subtotal_max' => 4,
                        'items' => [
                            ['codigo' => 'A1', 'label' => 'Portada: logos, organización de participantes, tutor, docente de PST, fecha, título del proyecto', 'max' => 0.25],
                            ['codigo' => 'A2', 'label' => 'Presentación: debe contener una página en español, y una página con la traducción al inglés', 'max' => 0.25],
                            ['codigo' => 'A3', 'label' => 'Introducción: coherente, clara, sencilla y que muestre la estructuración del informe', 'max' => 0.25],
                            ['codigo' => 'A4', 'label' => 'Registro o Licencia en Creative Commons (informe y software)', 'max' => 0.25],
                            ['codigo' => 'A5', 'label' => 'Diagnóstico: metodología participativa, sistematización y análisis estadístico social', 'max' => 0.25],
                            ['codigo' => 'A6', 'label' => 'Resultados y Conclusiones: muestra claramente los resultados y conclusiones del proyecto', 'max' => 1],
                            ['codigo' => 'A7', 'label' => 'Glosario de Términos', 'max' => 0.25],
                            ['codigo' => 'A8', 'label' => 'Referencias Bibliográficas recientes', 'max' => 0.25],
                            ['codigo' => 'A9', 'label' => 'Evidencias o Anexos: actas, asistencias a reuniones, fotografías, documentación', 'max' => 1],
                            ['codigo' => 'A10', 'label' => 'Calidad de la organización interna del proyecto – Cumple esquema PST IV vigente', 'max' => 0.25],
                        ],
                    ],
                    [
                        'codigo' => 'B',
                        'titulo' => 'B.- FASE I: PLANIFICACIÓN DEL PROYECTO',
                        'subtotal_max' => 5,
                        'items' => [
                            ['codigo' => 'B1', 'label' => 'Planificación de las fases: justifica Plan de desarrollo (Equipos, Roles, Calendario, Gantt)', 'max' => 1],
                            ['codigo' => 'B2', 'label' => 'Descripción y Abordaje de la Comunidad y estudio de factibilidad', 'max' => 1],
                            ['codigo' => 'B3', 'label' => 'Modelo Del Negocio: Nombre, objetivos estratégicos y especificación de los procesos', 'max' => 1],
                            ['codigo' => 'B4', 'label' => 'Necesidad Tecnológica: Modelo de Análisis, Caso de Uso, Diagrama de Actividad, Formulación del Problema', 'max' => 1],
                            ['codigo' => 'B5', 'label' => 'Reflexión: Presenta la reflexión crítica de la Fase I', 'max' => 1],
                        ],
                    ],
                    [
                        'codigo' => 'C',
                        'titulo' => 'C.- FASE II: REQUERIMIENTOS, DISEÑO Y DESARROLLO (SOFTWARE)',
                        'subtotal_max' => 4,
                        'items' => [
                            ['codigo' => 'C1', 'label' => 'Especificación de Requerimientos Funcionales y No Funcionales, plantillas y Caso de Uso del software', 'max' => 1],
                            ['codigo' => 'C2', 'label' => 'Muestra el texto descriptivo del Desarrollo del Software', 'max' => 0.5],
                            ['codigo' => 'C3', 'label' => 'Diseño: Nombre, alcance, metodología, Diagrama objeto/clase, Modelo E/R, Diccionario, Mapa Navegación, Componentes y Despliegue', 'max' => 1.5],
                            ['codigo' => 'C4', 'label' => 'Reflexión: Presenta la reflexión crítica de la Fase II', 'max' => 1],
                        ],
                    ],
                    [
                        'codigo' => 'D',
                        'titulo' => 'D.- FASE III: IMPLANTACIÓN, PRUEBAS Y OPTIMIZACIÓN',
                        'subtotal_max' => 2,
                        'items' => [
                            ['codigo' => 'D1', 'label' => 'Detección y corrección de errores, Estrategias de Implantación y resultados de la Implantación', 'max' => 1],
                            ['codigo' => 'D2', 'label' => 'Reflexión: Presenta la reflexión crítica de la Fase III', 'max' => 1],
                        ],
                    ],
                    [
                        'codigo' => 'E',
                        'titulo' => 'E.- FASE IV: RESULTADOS Y LOGROS DEL PROYECTO',
                        'subtotal_max' => 3,
                        'items' => [
                            ['codigo' => 'E1', 'label' => 'Descripción del producto, Diagrama lógico y físico de la Red, Factores y evaluación de Riesgo', 'max' => 2],
                            ['codigo' => 'E2', 'label' => 'Reflexión: Presenta la reflexión crítica de la Fase IV', 'max' => 1],
                        ],
                    ],
                    [
                        'codigo' => 'F',
                        'titulo' => 'F.- FASE V: MANUALES',
                        'subtotal_max' => 2,
                        'items' => [
                            ['codigo' => 'F1', 'label' => 'Presenta manuales: Usuario, Sistemas, Instalación, Normas y procedimientos, Políticas y estándares de seguridad informática (físicas y lógicas)', 'max' => 2],
                        ],
                    ],
                ],
                'seccion_individual' => null,
            ],

            [
                'codigo'                 => 'docente_implantacion_pst4',
                'trayectos'              => [4],
                'actor'                  => 'docente_proyecto',
                'actor_label'            => 'Docente de PST',
                'titulo'                 => 'IMPLANTACIÓN DEL SOFTWARE — DOCENTE PST IV',
                'subtitulo'              => 'Actor que evalúa: DOCENTE DE PST IV (Pág. 45 | 10 pts)',
                'valor_porcentual'       => 15,
                'puntaje_max_grupal'     => 10,
                'puntaje_max_individual' => 0,
                'puntaje_max_total'      => 10,
                'es_autoevaluacion'      => false,
                'secciones_grupales'     => [
                    [
                        'codigo' => 'IMP',
                        'titulo' => 'IMPLANTACIÓN DEL SOFTWARE',
                        'subtotal_max' => 10,
                        'items' => [
                            ['codigo' => 'I1', 'label' => '1.- Configuración de la arquitectura de red y los equipos de computación', 'max' => 1],
                            ['codigo' => 'I2', 'label' => '2.- Instalación en el servidor las herramientas necesarias', 'max' => 1],
                            ['codigo' => 'I3', 'label' => '3.- Instalación en las estaciones de trabajo los módulos del software', 'max' => 1],
                            ['codigo' => 'I4', 'label' => '4.- Registro de los datos maestros necesarios para el funcionamiento del software', 'max' => 1],
                            ['codigo' => 'I5', 'label' => '5.- Plan de Formación a los usuarios para el uso de los Módulos del software', 'max' => 1],
                            ['codigo' => 'I6', 'label' => '6.- Entrega de Manual de usuarios, sistemas e instalación', 'max' => 1],
                            ['codigo' => 'I7', 'label' => '7.- Aplicación de las pruebas de implantación del software', 'max' => 1],
                            ['codigo' => 'I8', 'label' => '8.- Análisis de los resultados arrojados en cada componente del software', 'max' => 1],
                            ['codigo' => 'I9', 'label' => '9.- Corrección de errores de las pruebas de implantación', 'max' => 1],
                            ['codigo' => 'I10', 'label' => '10.- Software implantado en la comunidad', 'max' => 1],
                        ],
                    ],
                ],
                'seccion_individual' => null,
            ],

            // =====================================================================
            // 4. ESTUDIANTE — AUTOEVALUACIÓN (PST I, II, III, IV - Págs. 26, 36, 40, 50)
            // =====================================================================
            [
                'codigo'                 => 'autoevaluacion',
                'trayectos'              => [1, 2, 3, 4],
                'actor'                  => 'estudiante',
                'actor_label'            => 'Estudiante (Autoevaluación)',
                'titulo'                 => 'AUTOEVALUACIÓN DEL ESTUDIANTE EN EL PROYECTO SOCIOTECNOLÓGICO',
                'subtitulo'              => 'Valor: 10% | Actor que evalúa: ESTUDIANTE (Escala: Siempre = 1 | A veces = 0,50 | Nunca = 0)',
                'valor_porcentual'       => 10,
                'puntaje_max_grupal'     => 0,
                'puntaje_max_individual' => 10,
                'puntaje_max_total'      => 10,
                'es_autoevaluacion'      => true,
                'escala_autoevaluacion'  => [
                    ['label' => 'Siempre', 'valor' => 1.0],
                    ['label' => 'A veces', 'valor' => 0.5],
                    ['label' => 'Nunca',   'valor' => 0.0],
                ],
                'secciones_grupales'     => [],
                'seccion_individual'     => [
                    'codigo' => 'AE',
                    'titulo' => '¿Cómo ha sido mi desempeño?',
                    'nota_actor' => 'Cada ítem se califica con: Siempre (1 pt), A veces (0,50 pts) o Nunca (0 pts). Total máximo: 10 pts (equivale al 10%).',
                    'subtotal_max' => 10,
                    'items' => [
                        ['codigo' => 'AE1',  'label' => '1. Entregué a tiempo las actividades asignadas.', 'max' => 1],
                        ['codigo' => 'AE2',  'label' => '2. Contribuí con mis acciones a mejorar la comunidad en la que trabajé.', 'max' => 1],
                        ['codigo' => 'AE3',  'label' => '3. Me identifiqué de manera personal con las tareas y actividades realizadas.', 'max' => 1],
                        ['codigo' => 'AE4',  'label' => '4. Fui tolerante y estuve dispuesto a aprender de otros, aceptando sus ideas y opiniones que en ocasiones eran distintas a las mías.', 'max' => 1],
                        ['codigo' => 'AE5',  'label' => '5. Me propuse como reto alcanzar un nivel de excelencia, reconociendo que mis habilidades y ritmo de aprendizaje es distinto al de los demás.', 'max' => 1],
                        ['codigo' => 'AE6',  'label' => '6. Asistí y realicé aportes en los puntos de control con el docente de proyecto.', 'max' => 1],
                        ['codigo' => 'AE7',  'label' => '7. Estuve presente y activo en las tres fases del Proyecto (diagnóstico, planificación y ejecución).', 'max' => 1],
                        ['codigo' => 'AE8',  'label' => '8. Fui solidario y demostré compañerismo con los integrantes de mi equipo de trabajo.', 'max' => 1],
                        ['codigo' => 'AE9',  'label' => '9. Contribuí a la independencia tecnológica de la patria.', 'max' => 1],
                        ['codigo' => 'AE10', 'label' => '10. Practiqué los valores que identificamos por mi equipo de trabajo.', 'max' => 1],
                    ],
                ],
            ],
        ];
    }
}
