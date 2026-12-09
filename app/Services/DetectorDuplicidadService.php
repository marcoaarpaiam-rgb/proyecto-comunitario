<?php

namespace App\Services;

use App\Models\ProyectoComunidad;
use App\Models\Equipo;
use App\Models\ModalidadProyecto;
use Illuminate\Support\Facades\DB;

class DetectorDuplicidadService
{
    /**
     * Evalúa si un título/proyecto en una comunidad colisiona con otro proyecto existente.
     *
     * @param int|null $idComunidad
     * @param string|null $titulo
     * @param int|null $idEquipoExcluir
     * @param int|null $idTipoProyecto
     * @param string|null $justificacion
     * @param int|null $idModalidad
     * @return array
     */
    public function verificarCoincidencia(
        ?int $idComunidad,
        ?string $titulo,
        ?int $idEquipoExcluir = null,
        ?int $idTipoProyecto = null,
        ?string $justificacion = null,
        ?int $idModalidad = null
    ): array {
        if (!$idComunidad || empty(trim($titulo ?? ''))) {
            return [
                'hay_coincidencia'       => false,
                'porcentaje'             => 0,
                'proyecto_coincidente'   => null,
                'requiere_justificacion' => false,
                'es_valido'              => true,
                'mensaje_error'          => null,
            ];
        }

        $tituloNormalizado = mb_strtolower(trim($titulo), 'UTF-8');
        $palabrasConsultadas = array_filter(
            explode(' ', preg_replace('/[^\p{L}\p{N}\s]/u', '', $tituloNormalizado)),
            fn($w) => mb_strlen($w) >= 4
        );

        // Buscar proyectos activos en la misma comunidad
        $proyectosQuery = ProyectoComunidad::where('pco_id_com', $idComunidad)
            ->where('pco_status', true)
            ->with(['equipo', 'tipoProyecto', 'modalidad']);

        if ($idEquipoExcluir) {
            $proyectosQuery->where('pco_id_equ', '!=', $idEquipoExcluir);
        }

        $proyectos = $proyectosQuery->get();

        $maxSimilitud = 0;
        $proyectoCoincidente = null;
        $motivoCoincidencia = '';

        foreach ($proyectos as $prev) {
            $tituloPrevio = mb_strtolower(trim($prev->equipo?->equ_titulo ?? ''), 'UTF-8');
            if (empty($tituloPrevio)) {
                continue;
            }

            if ($tituloNormalizado === $tituloPrevio) {
                $maxSimilitud = 100.0;
                $proyectoCoincidente = $prev;
                $motivoCoincidencia = 'Título idéntico';
                break;
            }

            $similitudCalculada = $this->calcularSimilitudTitulos($tituloNormalizado, $tituloPrevio, $palabrasConsultadas);

            // Mismo tipo de proyecto en la comunidad incrementa la ponderación temática
            if ($idTipoProyecto && $prev->pco_id_tpr == $idTipoProyecto) {
                $similitudCalculada = max($similitudCalculada, 55.0);
            }

            if ($similitudCalculada > $maxSimilitud) {
                $maxSimilitud = round($similitudCalculada, 1);
                $proyectoCoincidente = $prev;
                $motivoCoincidencia = "Similitud temática del {$maxSimilitud}%";
            }
        }

        $hayCoincidencia = ($maxSimilitud >= 50.0 && $proyectoCoincidente !== null);

        if (!$hayCoincidencia) {
            return [
                'hay_coincidencia'       => false,
                'porcentaje'             => 0,
                'proyecto_coincidente'   => null,
                'requiere_justificacion' => false,
                'es_valido'              => true,
                'mensaje_error'          => null,
            ];
        }

        // Si hay coincidencia, la justificación es obligatoria (mínimo 15 caracteres)
        $justificacionLimpia = trim($justificacion ?? '');
        $tieneJustificacionValida = mb_strlen($justificacionLimpia) >= 15;

        if (!$tieneJustificacionValida) {
            $nomComunidad = $proyectoCoincidente->comunidad?->com_nombre ?? 'la comunidad seleccionada';
            $codEquipo = $proyectoCoincidente->equipo?->equ_codigo ?? 'otro equipo';
            $titEquipo = $proyectoCoincidente->equipo?->equ_titulo ?? 'proyecto similar';

            return [
                'hay_coincidencia'       => true,
                'porcentaje'             => $maxSimilitud,
                'proyecto_coincidente'   => [
                    'pco_id'     => $proyectoCoincidente->pco_id,
                    'equ_id'     => $proyectoCoincidente->equipo?->equ_id,
                    'equ_codigo' => $proyectoCoincidente->equipo?->equ_codigo,
                    'equ_titulo' => $proyectoCoincidente->equipo?->equ_titulo,
                    'tipo'       => $proyectoCoincidente->tipoProyecto?->tpr_nombre,
                ],
                'requiere_justificacion' => true,
                'es_valido'              => false,
                'mensaje_error'          => "Se detectó coincidencia temática ({$maxSimilitud}%) con el proyecto '{$titEquipo}' (Equipo {$codEquipo}) en {$nomComunidad}. Para registrar este proyecto, debe ingresar una justificación obligatoria de al menos 15 caracteres explicando el motivo (ej: continuación de fase, módulo distinto o alcance complementario).",
            ];
        }

        return [
            'hay_coincidencia'       => true,
            'porcentaje'             => $maxSimilitud,
            'proyecto_coincidente'   => [
                'pco_id'     => $proyectoCoincidente->pco_id,
                'equ_id'     => $proyectoCoincidente->equipo?->equ_id,
                'equ_codigo' => $proyectoCoincidente->equipo?->equ_codigo,
                'equ_titulo' => $proyectoCoincidente->equipo?->equ_titulo,
                'tipo'       => $proyectoCoincidente->tipoProyecto?->tpr_nombre,
            ],
            'requiere_justificacion' => true,
            'es_valido'              => true,
            'justificacion'          => $justificacionLimpia,
            'mensaje_error'          => null,
        ];
    }

    /**
     * Calcula el porcentaje de similitud textual y por palabras clave (>= 4 letras) entre dos títulos.
     */
    private function calcularSimilitudTitulos(string $tituloA, string $tituloB, ?array $palabrasA = null): float
    {
        if ($tituloA === '' || $tituloB === '') {
            return 0.0;
        }
        if ($tituloA === $tituloB) {
            return 100.0;
        }

        similar_text($tituloA, $tituloB, $percent);

        $palabrasA ??= array_filter(
            explode(' ', preg_replace('/[^\p{L}\p{N}\s]/u', '', $tituloA)),
            fn($w) => mb_strlen($w) >= 4
        );
        $palabrasB = array_filter(
            explode(' ', preg_replace('/[^\p{L}\p{N}\s]/u', '', $tituloB)),
            fn($w) => mb_strlen($w) >= 4
        );
        $interseccion = array_intersect($palabrasA, $palabrasB);
        $scorePalabras = count($palabrasA) > 0
            ? (count($interseccion) / count($palabrasA)) * 100
            : 0.0;

        return max($percent, $scorePalabras);
    }

    /**
     * Valida las reglas institucionales por modalidad de proyecto:
     * Nuevo, Continuación, Reingeniería, Reactivación (Aplazado / No Presentado).
     */
    public function validarReglasModalidad(
        int $idComunidad,
        int $idModalidad,
        ?int $idProyectoPrevio,
        int $idEquipoActual,
        int $trayectoNumero,
        ?string $justificacionTecnica = null,
        ?int $idTipoProyecto = null,
        ?string $tituloActual = null
    ): array {
        $modalidad = ModalidadProyecto::find($idModalidad);
        $modNombre = mb_strtolower(trim($modalidad?->mpr_nombre ?? 'nuevo'), 'UTF-8');

        $esContinuacion = str_contains($modNombre, 'continuaci');
        $esReingenieria = str_contains($modNombre, 'reingenier');
        $esReactivacionAplazado = str_contains($modNombre, 'reactivaci') && str_contains($modNombre, 'aplazado');
        $esReactivacionNoPres = str_contains($modNombre, 'reactivaci') && str_contains($modNombre, 'no presentado');
        $esNuevo = !$esContinuacion && !$esReingenieria && !$esReactivacionAplazado && !$esReactivacionNoPres;

        // Proyectos existentes en la misma comunidad (excluyendo el equipo actual)
        $proyectosComunidad = ProyectoComunidad::where('pco_id_com', $idComunidad)
            ->where('pco_status', true)
            ->where('pco_id_equ', '!=', $idEquipoActual)
            ->with(['equipo.seccion', 'equipo.trayecto', 'tipoProyecto', 'resultadoProyecto.estadoProyecto'])
            ->get();

        // 1. MODALIDAD: NUEVO
        if ($esNuevo) {
            $alertaAmarilla = null;

            if ($trayectoNumero === 1) {
                // Trayecto I (Alfabetización Tecnológica): NO bloquear, solo emitir alerta amarilla informativa
                $existentes = $proyectosComunidad->filter(function ($p) {
                    return !$p->pco_cerrado_aplazado && ($p->equipo?->equ_status ?? true);
                });
                if ($existentes->isNotEmpty()) {
                    $lista = $existentes->map(function ($p) {
                        $cod = $p->equipo?->equ_codigo ?? 'S/C';
                        $sec = $p->equipo?->seccion?->sec_codigo ?? 'S/S';
                        $tit = $p->equipo?->equ_titulo ?? 'Proyecto';
                        return "{$cod} (Sec. {$sec}): {$tit}";
                    })->implode(' | ');
                    $alertaAmarilla = "Esta comunidad ya posee proyectos registrados ({$lista}). El Docente de Proyecto evaluará si aprueba este nuevo proyecto de Alfabetización Tecnológica.";
                }

                return [
                    'es_valido'       => true,
                    'campo_error'     => null,
                    'mensaje_error'   => null,
                    'pco_id_previo'   => null,
                    'alerta_amarilla' => $alertaAmarilla,
                ];
            }

            // Trayectos II, III y IV: solo bloquear si coincide el mismo Tipo de Proyecto o similitud temática >= 50%
            $tipoProyectoObjetivo = $idTipoProyecto ?: \App\Models\TipoProyecto::obtenerIdPorTrayecto($trayectoNumero);
            $tituloNormalizado = mb_strtolower(trim((string) ($tituloActual ?: Equipo::where('equ_id', $idEquipoActual)->value('equ_titulo') ?: '')), 'UTF-8');

            $conflictoMismoTipoOTema = $proyectosComunidad->first(function ($p) use ($tipoProyectoObjetivo, $tituloNormalizado) {
                if ($p->pco_cerrado_aplazado) {
                    return false;
                }
                $traPrev = (int) ($p->equipo?->equ_id_tra ?? $p->equipo?->trayecto?->tra_numero ?? 0);
                if ($traPrev > 0 && $traPrev < 2) {
                    return false;
                }
                $estadoNombre = mb_strtolower($p->resultadoProyecto?->estadoProyecto?->epr_nombre ?? '', 'UTF-8');
                $esAplazadoONoPres = str_contains($estadoNombre, 'aplazado') || str_contains($estadoNombre, 'no presentado');
                if ($esAplazadoONoPres) {
                    return false;
                }
                $estaActivoOAprobado = ($p->equipo?->equ_status ?? false) || str_contains($estadoNombre, 'aprobado') || $p->pco_comunidad_aprobada;
                if (!$estaActivoOAprobado) {
                    return false;
                }

                $mismoTipo = $tipoProyectoObjetivo && (int) $p->pco_id_tpr === (int) $tipoProyectoObjetivo;
                $similitud = $this->calcularSimilitudTitulos(
                    $tituloNormalizado,
                    mb_strtolower(trim((string) ($p->equipo?->equ_titulo ?? '')), 'UTF-8')
                );

                return $mismoTipo || $similitud >= 50.0;
            });

            if ($conflictoMismoTipoOTema) {
                $cod = $conflictoMismoTipoOTema->equipo?->equ_codigo ?? 'Existente';
                $tipoNom = $conflictoMismoTipoOTema->tipoProyecto?->tpr_nombre ?? 'mismo tipo de proyecto';
                return [
                    'es_valido'       => false,
                    'campo_error'     => 'pco_id_com',
                    'mensaje_error'   => "Esta comunidad ya posee un proyecto activo o aprobado del tipo «{$tipoNom}» o con temática equivalente ({$cod}). Para ese mismo tipo debes seleccionar Continuación, Reingeniería o Reactivación según corresponda (puedes registrar «Nuevo» solo si corresponde a un tipo de proyecto distinto).",
                    'pco_id_previo'   => null,
                    'alerta_amarilla' => null,
                ];
            }

            return [
                'es_valido'       => true,
                'campo_error'     => null,
                'mensaje_error'   => null,
                'pco_id_previo'   => null,
                'alerta_amarilla' => null,
            ];
        }

        // 2. MODALIDADES QUE EXIGEN PROYECTO PREVIO
        if (!$idProyectoPrevio) {
            return [
                'es_valido'       => false,
                'campo_error'     => 'pco_id_pco_previo',
                'mensaje_error'   => 'Debes seleccionar el proyecto previo asociado a esta modalidad.',
                'pco_id_previo'   => null,
                'alerta_amarilla' => null,
            ];
        }

        $previo = ProyectoComunidad::with(['equipo', 'resultadoProyecto.estadoProyecto'])
            ->where('pco_id', $idProyectoPrevio)
            ->where('pco_id_com', $idComunidad)
            ->first();

        if (!$previo) {
            return [
                'es_valido'       => false,
                'campo_error'     => 'pco_id_pco_previo',
                'mensaje_error'   => 'El proyecto previo seleccionado no pertenece a la comunidad indicada.',
                'pco_id_previo'   => null,
                'alerta_amarilla' => null,
            ];
        }

        $estadoPrev = mb_strtolower($previo->resultadoProyecto?->estadoProyecto?->epr_nombre ?? '', 'UTF-8');
        $actaPrev = DB::table('actas_finales_trayecto')->where('id_proyecto', $previo->pco_id)->first();
        $esAprobado = str_contains($estadoPrev, 'aprobado') || ($actaPrev && (float) $actaPrev->calificacion_definitiva_cuantitativa >= 16.00);
        $esAplazado = $previo->pco_cerrado_aplazado || str_contains($estadoPrev, 'aplazado') || str_contains($estadoPrev, 'reprobado') || ($actaPrev && (float) $actaPrev->calificacion_definitiva_cuantitativa < 16.00);
        $esNoPresentado = str_contains($estadoPrev, 'no presentado');

        if ($esContinuacion || $esReingenieria) {
            if (!$esAprobado) {
                return [
                    'es_valido'       => false,
                    'campo_error'     => 'pco_id_pco_previo',
                    'mensaje_error'   => 'Para Continuación o Reingeniería solo puedes seleccionar un proyecto previo Aprobado en esa comunidad.',
                    'pco_id_previo'   => null,
                    'alerta_amarilla' => null,
                ];
            }
            if ($esReingenieria && mb_strlen(trim($justificacionTecnica ?? '')) < 15) {
                return [
                    'es_valido'       => false,
                    'campo_error'     => 'pco_justificacion_duplicidad',
                    'mensaje_error'   => 'En modalidad Reingeniería debes ingresar una justificación técnica de al menos 15 caracteres para la aprobación del docente.',
                    'pco_id_previo'   => null,
                    'alerta_amarilla' => null,
                ];
            }
        } elseif ($esReactivacionAplazado) {
            if (!$esAplazado) {
                return [
                    'es_valido'       => false,
                    'campo_error'     => 'pco_id_pco_previo',
                    'mensaje_error'   => 'Para Reactivación de Aplazado debes seleccionar un proyecto previo marcado como Aplazado.',
                    'pco_id_previo'   => null,
                    'alerta_amarilla' => null,
                ];
            }
            // Bloquear si algún integrante del equipo actual perteneció al equipo aplazado
            $integrantesPrevios = DB::table('equipo_integrante')
                ->where('ein_id_equ', $previo->pco_id_equ)
                ->pluck('ein_id_usu')
                ->toArray();

            $coincidencias = DB::table('equipo_integrante as ei')
                ->join('usuario as u', 'u.usu_id', '=', 'ei.ein_id_usu')
                ->where('ei.ein_id_equ', $idEquipoActual)
                ->where('ei.ein_status', true)
                ->whereIn('ei.ein_id_usu', $integrantesPrevios)
                ->select('u.usu_primer_nombre', 'u.usu_primer_apellido', 'u.usu_cedula')
                ->get();

            if ($coincidencias->isNotEmpty()) {
                $nombres = $coincidencias->map(fn($u) => trim("{$u->usu_primer_nombre} {$u->usu_primer_apellido} ({$u->usu_cedula})"))->implode(', ');
                return [
                    'es_valido'       => false,
                    'campo_error'     => 'pco_id_pco_previo',
                    'mensaje_error'   => "Bloqueado: Un proyecto aplazado no puede ser retomado por integrantes del equipo anterior ({$nombres}).",
                    'pco_id_previo'   => null,
                    'alerta_amarilla' => null,
                ];
            }
        } elseif ($esReactivacionNoPres) {
            if (!$esNoPresentado) {
                return [
                    'es_valido'       => false,
                    'campo_error'     => 'pco_id_pco_previo',
                    'mensaje_error'   => 'Para Reactivación de No Presentado debes seleccionar un proyecto previo marcado como No Presentado.',
                    'pco_id_previo'   => null,
                    'alerta_amarilla' => null,
                ];
            }
        }

        return [
            'es_valido'       => true,
            'campo_error'     => null,
            'mensaje_error'   => null,
            'pco_id_previo'   => $previo->pco_id,
            'alerta_amarilla' => null,
        ];
    }
}
