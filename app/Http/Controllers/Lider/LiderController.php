<?php

namespace App\Http\Controllers\Lider;

use App\Http\Controllers\Controller;
use App\Models\Entregable;
use App\Models\TipoEntregableTrayecto;
use App\Models\EquipoIntegrante;
use App\Models\PuntoControl;
use App\Models\Socializacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use App\Models\Equipo;
use App\Models\Notificacion;

class LiderController extends Controller
{
    private function getEquipo()
    {
        // 1. Buscamos primero el ID del equipo del líder activo
        $integrante = EquipoIntegrante::where('ein_id_usu', auth()->id())
            ->where('ein_es_lider', true)
            ->where('ein_status', true)
            ->first();

        if (!$integrante) {
            return null;
        }

        // 2. Hacemos la consulta directa sobre Equipo exactamente como en la foto
        return Equipo::where('equ_id', $integrante->ein_id_equ)
            ->where('equ_status', true)
            ->with([
                'trayecto',
                'seccion',
                'integrantes.usuario',
                'proyectoComunidad.comunidad',
                'proyectoComunidad.tipoProyecto',
                'proyectoComunidad.modalidad',
            ])
            ->first();
    }

    public function dashboard()
    {
        $equipo = $this->getEquipo();
        $carta  = ($equipo && $equipo->proyectoComunidad)
            ? \App\Models\CartaPresentacion::where('cpr_id_pco',
                $equipo->proyectoComunidad->pco_id)->first()
            : null;

        return Inertia::render('Lider/Dashboard', [
            'equipo'        => $equipo,
            'puntosControl' => $equipo
                ? \App\Models\PuntoControl::where('puc_id_equ', $equipo->equ_id)
                    ->where('puc_status', true)
                    ->with('seguimientos')
                    ->orderBy('puc_orden')->get()
                : [],
            'entregables'   => $equipo
                ? \App\Models\Entregable::where('entr_id_equ', $equipo->equ_id)
                    ->with('tipoEntregable')
                    ->orderBy('entr_fecha_subida','desc')->get()
                : [],
            
            'notificaciones' => \App\Models\Notificacion::where('not_id_usu', auth()->id())
                ->with('tipoNotificacion')
                ->orderBy('not_fecha_generacion', 'desc')
                ->take(10)
                ->get(),
            'socializaciones' => $equipo
                ? \App\Models\Socializacion::where('soc_id_equ', $equipo->equ_id)
                    ->with('tipoSocializacion')
                    ->orderBy('soc_fecha', 'desc')
                    ->get()
                : [],
            'carta' => $carta,
        ]);
            
    }

    public function entregables()
    {
        $equipo = $this->getEquipo();
        if (!$equipo) return redirect()->route('lider.dashboard');

        $semestreActivo = app(\App\Services\DiagnosticoProyectoService::class)->obtenerSemestreSeccion((int) ($equipo->equ_id_sec ?? 0));
        $semestreNumero = str_contains($semestreActivo, '2') ? '2' : '1';

        $catalogoPnfi = \App\Models\CatalogoEntregablePnfi::where('cep_id_trayecto', $equipo->equ_id_tra)
            ->where('cep_activo', true)
            ->where(function ($q) use ($semestreActivo, $semestreNumero) {
                $q->where('cep_semestre', $semestreActivo)
                  ->orWhere('cep_semestre', $semestreNumero)
                  ->orWhere('cep_semestre', "Semestre {$semestreNumero}");
            })
            ->orderBy('cep_orden')
            ->get();

        $catalogoIds = $catalogoPnfi->pluck('cep_id');

        $entregables = Entregable::where('entr_id_equ', $equipo->equ_id)
            ->where(function ($q) use ($catalogoIds) {
                $q->whereIn('entr_id_cep', $catalogoIds)
                  ->orWhereNull('entr_id_cep');
            })
            ->with(['tipoEntregable', 'catalogoPnfi'])
            ->orderBy('entr_fecha_subida', 'desc')
            ->get();

        $trayectoNum = (int) ($equipo->equ_id_tra ?: ($equipo->trayecto?->tra_numero ?: 1));

        $socFinalAprobada = \App\Models\Socializacion::where('soc_id_equ', $equipo->equ_id)
            ->where(function ($q) use ($trayectoNum) {
                $q->whereHas('tipoSocializacion', fn($sq) => $sq->where('tso_orden', 2));
                if ($trayectoNum === 1) {
                    $q->orWhereHas('tipoSocializacion', fn($sq) => $sq->whereRaw('LOWER(tso_nombre) LIKE ?', ['%alfabet%']));
                }
            })
            ->where('soc_aprobado', true)
            ->exists();

        return Inertia::render('Lider/Entregables', [
            'equipo'      => $equipo,
            'entregables' => $entregables,
            'tiposEntregable' => TipoEntregableTrayecto::where(
                'tet_trayecto_numero',
                $trayectoNum
            )->where('tet_status', true)->get(),
            'catalogoPnfi' => $catalogoPnfi,
            'cartaAprobada' => $equipo && $equipo->proyectoComunidad
                ? \App\Models\CartaPresentacion::where('cpr_id_pco', $equipo->proyectoComunidad->pco_id)
                    ->whereNotNull('cpr_fecha_aprobacion')
                    ->exists()
                : false,
            'socFinalAprobada' => $socFinalAprobada,
            'semestreActivo' => $semestreActivo,
        ]);
    }

    public function subirEntregable(Request $request)
    {
        $request->validate([
            'entr_id_tet'         => 'nullable|exists:tipo_entregable_trayecto,tet_id',
            'entr_id_cep'         => 'nullable|exists:catalogo_entregables_pnfi,cep_id',
            'entr_nombre_archivo' => 'required|string|max:255',
            'archivo'             => 'required|file|max:30720|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,odt,zip,png,jpg,jpeg',
        ], [
            'entr_nombre_archivo.required' => 'El nombre del archivo es obligatorio.',
            'archivo.required'             => 'Debes seleccionar un archivo.',
            'archivo.max'                  => 'El archivo no puede superar 30 MB.',
        ]);

        if (empty($request->entr_id_tet) && empty($request->entr_id_cep)) {
            return back()->withErrors(['archivo' => 'Debes seleccionar el tipo o entregable del catálogo PNFI.']);
        }

        $equipo = $this->getEquipo();
        if (!$equipo) return back()->withErrors(['equipo' => 'No tienes equipo asignado.']);

        $trayectoNum = (int) ($equipo->equ_id_tra ?: ($equipo->trayecto?->tra_numero ?: 1));

        // Validar que el tipo de entregable corresponda estrictamente al trayecto del equipo
        if (!empty($request->entr_id_tet)) {
            $tetValido = TipoEntregableTrayecto::where('tet_id', $request->entr_id_tet)
                ->where('tet_trayecto_numero', $trayectoNum)
                ->where('tet_status', true)
                ->exists();
            if (!$tetValido) {
                return back()->withErrors(['entr_id_tet' => 'El tipo de entregable no corresponde al trayecto de tu equipo.']);
            }
        }

        if (!empty($request->entr_id_cep)) {
            $semestreActivo = app(\App\Services\DiagnosticoProyectoService::class)->obtenerSemestreSeccion((int) ($equipo->equ_id_sec ?? 0));
            $semestreNumero = str_contains($semestreActivo, '2') ? '2' : '1';

            $cepValido = \App\Models\CatalogoEntregablePnfi::where('cep_id', $request->entr_id_cep)
                ->where('cep_id_trayecto', $equipo->equ_id_tra)
                ->where('cep_activo', true)
                ->where(function ($q) use ($semestreActivo, $semestreNumero) {
                    $q->where('cep_semestre', $semestreActivo)
                      ->orWhere('cep_semestre', $semestreNumero)
                      ->orWhere('cep_semestre', "Semestre {$semestreNumero}");
                })
                ->exists();

            if (!$cepValido) {
                return back()->withErrors(['entr_id_cep' => 'El entregable seleccionado no corresponde al semestre actual de tu sección.']);
            }
        }

        // Bloquear toda carga hasta que la Socialización Final (o Alfabetización Tecnológica en Trayecto I) esté aprobada
        $socFinalAprobada = \App\Models\Socializacion::where('soc_id_equ', $equipo->equ_id)
            ->where(function ($q) use ($trayectoNum) {
                $q->whereHas('tipoSocializacion', fn($sq) => $sq->where('tso_orden', 2));
                if ($trayectoNum === 1) {
                    $q->orWhereHas('tipoSocializacion', fn($sq) => $sq->whereRaw('LOWER(tso_nombre) LIKE ?', ['%alfabet%']));
                }
            })
            ->where('soc_aprobado', true)
            ->exists();

        if (!$socFinalAprobada) {
            $msgBloqueo = $trayectoNum === 1
                ? 'La carga de entregables está bloqueada hasta que la Alfabetización Tecnológica o Socialización Final de tu equipo esté aprobada.'
                : 'La carga de entregables está bloqueada hasta que la Socialización Final de tu equipo esté formalmente aprobada por el jurado evaluador.';
            return back()->withErrors(['archivo' => $msgBloqueo]);
        }

        // Resolver vinculación al Catálogo Oficial PNFI automáticamente en el backend si no vino explícita
        if (empty($request->entr_id_cep)) {
            $semestreActivo = app(\App\Services\DiagnosticoProyectoService::class)->obtenerSemestreSeccion((int) ($equipo->equ_id_sec ?? 0));
            $semestreNumero = str_contains($semestreActivo, '2') ? '2' : '1';
            $tetNombre = !empty($request->entr_id_tet)
                ? TipoEntregableTrayecto::where('tet_id', $request->entr_id_tet)->value('tet_nombre')
                : null;

            $cepQuery = \App\Models\CatalogoEntregablePnfi::where('cep_id_trayecto', $equipo->equ_id_tra)
                ->where('cep_activo', true)
                ->where(function ($q) use ($semestreActivo, $semestreNumero) {
                    $q->where('cep_semestre', $semestreActivo)
                      ->orWhere('cep_semestre', $semestreNumero)
                      ->orWhere('cep_semestre', "Semestre {$semestreNumero}");
                });

            $cepMatch = null;
            if ($tetNombre) {
                $cepMatch = (clone $cepQuery)->whereRaw('LOWER(TRIM(cep_nombre)) LIKE ?', ['%' . mb_strtolower(trim($tetNombre), 'UTF-8') . '%'])->first();
            }
            if (!$cepMatch) {
                $cepMatch = $cepQuery->orderBy('cep_orden')->first();
            }
            if ($cepMatch) {
                $request->merge(['entr_id_cep' => $cepMatch->cep_id]);
            }
        }

        // Si no viene entr_id_tet pero viene entr_id_cep, mapear un default para compatibilidad con esquemas viejos
        $idTet = $request->entr_id_tet;
        if (empty($idTet) && !empty($request->entr_id_cep)) {
            $defaultTet = TipoEntregableTrayecto::where('tet_trayecto_numero', $trayectoNum)
                ->where('tet_status', true)
                ->value('tet_id');
            $idTet = $defaultTet ?: null;
        }

        if (!$equipo->proyectoComunidad || (!$equipo->proyectoComunidad->pco_comunidad_aprobada && !$equipo->proyectoComunidad->pco_fecha_aprobacion)) {
            return back()->withErrors([
                'equipo' => 'Tu equipo debe postular los datos comunitarios y recibir la aprobación del docente antes de subir entregables.'
            ]);
        }

        // Verificar que la carta de presentación está aprobada
        $carta = \App\Models\CartaPresentacion::where('cpr_id_pco', $equipo->proyectoComunidad?->pco_id)
            ->whereNotNull('cpr_fecha_aprobacion')
            ->first();

        if (!$carta) {
            return back()->withErrors([
                'carta' => 'Debes tener la carta de presentación aprobada antes de subir entregables.'
            ]);
        }

        $fechaLimite = $equipo->proyectoComunidad?->pco_fecha_limite;
        $aTiempo = $fechaLimite ? now()->toDateString() <= $fechaLimite : null;
        
        // Verificar si ya existe un entregable del mismo tipo o catálogo pendiente o aprobado
        $activoQuery = \App\Models\Entregable::where('entr_id_equ', $equipo->equ_id)
            ->where('entr_status', true)
            ->where(fn($q) => $q->whereNull('entr_aprobado')->orWhere('entr_aprobado', true));

        if (!empty($request->entr_id_cep)) {
            $activoQuery->where('entr_id_cep', $request->entr_id_cep);
        } elseif (!empty($idTet)) {
            $activoQuery->where('entr_id_tet', $idTet);
        }
        $activo = $activoQuery->first();

        if ($activo) {
            return back()->withErrors([
                'archivo' => is_null($activo->entr_aprobado)
                    ? 'Ya tienes un entregable de este tipo en revisión. Espera la respuesta del profesor.'
                    : 'Este tipo de entregable ya fue aprobado; no es necesario subir otro.',
            ]);
        }

        $versionQuery = \App\Models\Entregable::where('entr_id_equ', $equipo->equ_id);
        if (!empty($request->entr_id_cep)) {
            $versionQuery->where('entr_id_cep', $request->entr_id_cep);
        } elseif (!empty($idTet)) {
            $versionQuery->where('entr_id_tet', $idTet);
        }
        $nuevaVersion = ($versionQuery->count() + 1) . '.0';

        $ruta = $request->file('archivo')->store('entregables/' . $equipo->codigo_archivo, 'public');
        Entregable::create([
            'entr_id_equ'              => $equipo->equ_id,
            'entr_id_tet'              => $idTet,
            'entr_id_cep'              => $request->entr_id_cep,
            'entr_nombre_archivo'      => $request->entr_nombre_archivo,
            'entr_ruta'                => $ruta,
            'entr_version'             => $nuevaVersion, 
            'entr_es_entregable_final' => $esFinal,
            'entr_a_tiempo'            => $aTiempo,
            'entr_aprobado'            => null,
            'entr_status'              => true,
            'entr_id_usu_created'      => auth()->id(),
        ]);

        // Notificar al profesor(es) de la sección
        if ($equipo->equ_id_sec) {
            $profesoresIds = \App\Models\ProfesorSeccion::where('pse_id_sec', $equipo->equ_id_sec)
                ->where('pse_status', true)
                ->pluck('pse_id_usu');

            $tipoNotif = \App\Models\TipoNotificacion::where('tno_nombre', 'like', '%Entregable%')->value('tno_id')
                ?? \App\Models\TipoNotificacion::first()?->tno_id;

            foreach ($profesoresIds as $profId) {
                \App\Models\Notificacion::create([
                    'not_id_usu'           => $profId,
                    'not_id_tno'           => $tipoNotif,
                    'not_id_equ'           => $equipo->equ_id,
                    'not_mensaje'          => "El equipo {$equipo->equ_codigo} ha subido el entregable: \"{$request->entr_nombre_archivo}\".",
                    'not_leida'            => false,
                    'not_fecha_generacion' => now(),
                ]);
            }
        }

        return back()->with('success', 'Entregable subido. El profesor lo revisará pronto.');
    }

    public function miEquipo()
    {
        $equipo = $this->getEquipo();
        if (!$equipo) {
            return redirect('/lider');
        }

        $diagnosticoService = new \App\Services\DiagnosticoProyectoService();
        $semanaActual = $diagnosticoService->calcularSemanaActualPeriodo();
        $maxSem = PuntoControl::where('puc_id_equ', $equipo->equ_id)->max('puc_semana');
        if ($semanaActual <= 1 && $maxSem) {
            $semanaActual = min(18, max(1, (int) $maxSem));
        }

        $diagnostico = $diagnosticoService->diagnosticarEquipo($equipo->equ_id, $semanaActual);

        $acuerdosPendientes = \Illuminate\Support\Facades\Schema::hasTable('acuerdos_encuentro')
            ? \App\Models\AcuerdoEncuentro::whereHas('seguimiento', fn($q) => $q->where('seq_id_equ', $equipo->equ_id))
                ->whereIn('acue_estado', ['pendiente', 'en_proceso'])
                ->orderBy('acue_fecha_limite')
                ->get()
            : collect([]);

        // Puntos de control del equipo con seguimiento, acuerdos, asistencias y entregables
        $puntosControl = PuntoControl::where('puc_id_equ', $equipo->equ_id)
            ->where('puc_status', true)
            ->with([
                'seguimiento.tipoEncuentro',
                'seguimiento.acuerdos',
                'seguimiento.asistencias.usuario',
                'entregables.tipoEntregable',
            ])
            ->orderBy('puc_orden')
            ->orderBy('puc_semana')
            ->get();

        // Registro completo de asistencias y participaciones de todo el equipo (Transparencia Grupal)
        $asistenciasGrupo = \Illuminate\Support\Facades\DB::table('asistencia_punto_control as apc')
            ->join('seguimiento_equipo as seq', 'apc.apc_id_seq', '=', 'seq.seq_id')
            ->join('punto_control as puc', 'seq.seq_id_puc', '=', 'puc.puc_id')
            ->join('usuario as usu', 'apc.apc_id_usu', '=', 'usu.usu_id')
            ->leftJoin('usuario as editor', 'apc.apc_id_usu_updated', '=', 'editor.usu_id')
            ->where('seq.seq_id_equ', $equipo->equ_id)
            ->select(
                'apc.apc_id',
                'apc.apc_id_usu as usu_id',
                'puc.puc_id as puc_id',
                'usu.usu_cedula as cedula',
                \Illuminate\Support\Facades\DB::raw("CONCAT(usu.usu_primer_nombre, ' ', usu.usu_primer_apellido) as estudiante"),
                'puc.puc_nombre as punto_control',
                'puc.puc_semana as semana',
                'seq.seq_fecha_registro as fecha',
                'apc.apc_asistio as asistio',
                'apc.apc_justificado as justificado',
                'apc.apc_participo as participo',
                'apc.apc_motivo_edicion as motivo_edicion',
                'apc.apc_updated_at as updated_at',
                \Illuminate\Support\Facades\DB::raw("CONCAT(editor.usu_primer_nombre, ' ', editor.usu_primer_apellido) as editado_por")
            )
            ->orderBy('seq.seq_fecha_registro', 'desc')
            ->orderBy('usu.usu_primer_apellido', 'asc')
            ->get();

        $resumenIntegrantes = $equipo->integrantes->filter(fn($i) => $i->ein_status !== false)->map(function ($int) use ($asistenciasGrupo) {
            $registros = $asistenciasGrupo->where('usu_id', $int->ein_id_usu);
            $total = $registros->count();
            $asistencias = $registros->where('asistio', 1)->count();
            $justificados = $registros->where('justificado', 1)->count();
            $participaciones = $registros->where('participo', 1)->count();
            $porcentajeAsistencia = $total > 0 ? round((($asistencias + $justificados) / $total) * 100, 1) : 100.0;
            return [
                'usu_id' => $int->ein_id_usu,
                'nombre' => $int->usuario ? ($int->usuario->usu_primer_nombre . ' ' . $int->usuario->usu_primer_apellido) : 'Sin nombre',
                'cedula' => $int->usuario?->usu_cedula ?? 'S/C',
                'es_lider' => (bool) $int->ein_es_lider,
                'total_encuentros' => $total,
                'asistencias' => $asistencias,
                'justificados' => $justificados,
                'participaciones' => $participaciones,
                'porcentaje_asistencia' => $porcentajeAsistencia,
            ];
        })->values();

        $misAsistencias = $asistenciasGrupo->where('usu_id', auth()->id())->take(8)->values();

        $cartaAprobada = ($equipo->proyectoComunidad && $equipo->proyectoComunidad->pco_id)
            ? \App\Models\CartaPresentacion::where('cpr_id_pco', $equipo->proyectoComunidad->pco_id)
                ->whereNotNull('cpr_fecha_aprobacion')
                ->exists()
            : false;

        return Inertia::render('Lider/MiEquipo', [
            'equipo' => $equipo,
            'actaCerrada' => $equipo->estaCerradoPorActa(),
            'cartaAprobada' => $cartaAprobada,
            'puntosControl' => $cartaAprobada ? $puntosControl : collect([]),
            'diagnostico' => $diagnostico,
            'acuerdosPendientes' => $acuerdosPendientes,
            'misAsistencias' => $misAsistencias,
            'asistenciasGrupo' => $asistenciasGrupo,
            'resumenIntegrantes' => $resumenIntegrantes,
            'tutor' => \App\Models\Tutor::where('tut_id_equ', $equipo->equ_id)
                ->where('tut_status', true)
                ->with('usuario')
                ->first(),

            'profesoresDisponibles' => \App\Models\Usuario::whereHas('usuarioRoles', fn($q) =>
                $q->where('uro_status', true)
                ->whereHas('rol', fn($r) => $r->where('rol_nombre', 'profesor_proyecto'))
            )->get(['usu_id', 'usu_cedula', 'usu_primer_nombre', 'usu_primer_apellido']),
        ]);
    }

    public function miProyecto()
    {
        $equipo = $this->getEquipo();
        if (!$equipo) {
            return redirect('/lider');
        }
        // Buscar responsable actual de la comunidad
        $resp = ($equipo->proyectoComunidad && $equipo->proyectoComunidad->pco_id_com)
            ? \App\Models\ResponsableComunidad::with('usuario')
                ->where('rco_id_com', $equipo->proyectoComunidad->pco_id_com)
                ->where('rco_status', true)->latest('rco_id')->first()
            : null;

        $responsable = $resp ? [
            'rco_id'           => $resp->rco_id,
            'rco_nombre'       => trim(($resp->usuario->usu_primer_nombre ?? '') . ' ' . ($resp->usuario->usu_primer_apellido ?? '')),
            'rco_cedula'       => $resp->usuario?->usu_cedula,
            'rco_rif'          => $resp->usuario?->usu_rif,
            'rco_cargo'        => \App\Models\PersonaCargo::where('pca_id_usu', $resp->rco_id_usu)
                                    ->where('pca_status', true)->latest('pca_id')->value('pca_cargo'),
            'rco_telefono'     => $resp->usuario?->usu_telefono,
            'rco_email'        => $resp->usuario?->usu_email,
            'rco_fecha_inicio' => $resp->rco_fecha_inicio,
        ] : null;

        return Inertia::render('Lider/MiProyecto', [
            'equipo'             => $equipo,
            'actaCerrada'        => $equipo->estaCerradoPorActa(),
            'responsable'        => $responsable,
            'comunidades'        => \App\Models\Comunidad::where('com_status', true)
                                     ->with([
                                         'tipoOrganizacion',
                                         'proyectos.equipo.seccion',
                                         'proyectos.equipo.trayecto',
                                         'proyectos.equipo.integrantes',
                                         'proyectos.resultadoProyecto.estadoProyecto',
                                     ])
                                     ->orderBy('com_nombre')->get(),
            'cargosComunitarios' => \App\Models\CatalogoCargoComunitario::where('ccc_status', true)
                                     ->orderBy('ccc_nombre')->get(),
            'solicitudesCatalogo'=> \App\Models\SolicitudCatalogo::where('sol_id_usu_solicitante', auth()->id())
                                     ->with('tipoOrganizacion')
                                     ->orderByDesc('sol_id')->get(),
            'tiposOrganizacion'  => \App\Models\TipoOrganizacion::where('tor_status', true)->orderBy('tor_nombre')->get(),
            'tiposProyecto'      => \App\Models\TipoProyecto::where('tpr_status', true)->orderBy('tpr_nombre')->get(),
            'modalidades'        => \App\Models\ModalidadProyecto::where('mpr_status', true)->orderBy('mpr_nombre')->get(),
        ]);
    }

    public function postularComunidad(Request $request)
    {
        $lider = auth()->user();
        $equipo = $this->getEquipo();
        if (!$equipo) {
            return back()->withErrors(['equipo' => 'No tienes equipo activo asignado como líder.']);
        }
        if ($equipo->estaCerradoPorActa()) {
            return back()->withErrors(['proyecto' => 'Modo Solo Lectura: El Acta Final de tu proyecto ya fue cerrada; no se puede modificar la comunidad.']);
        }

        if ($equipo->proyectoComunidad && ($equipo->proyectoComunidad->pco_comunidad_aprobada || $equipo->proyectoComunidad->pco_fecha_aprobacion)) {
            return back()->withErrors(['proyecto' => 'La vinculación comunitaria de tu equipo ya fue aprobada por el docente.']);
        }

        $request->validate([
            'pco_id_com'                     => 'required|exists:comunidad,com_id',
            'rco_cedula'                     => ['required', 'regex:/^(V|E)-?[0-9]{6,10}$/i'],
            'rco_rif'                        => ['required', 'regex:/^(J|G|V|E|P)-?[0-9]{8,9}(-[0-9])?$/i'],
            'rco_nombre'                     => 'required|string|max:60',
            'rco_apellido'                   => 'nullable|string|max:60',
            'rco_telefono'                   => 'required|regex:/^\d{7,15}$/',
            'rco_email'                      => 'required|email|max:150',
            'rco_cargo'                      => 'required|string|max:120',
            'pco_resumen'                    => 'required|string|min:10|max:255',
            'pco_proceso_investigacion'      => 'required|string|max:150',
            'pco_tipo_investigacion'         => 'required|string|max:150',
            'pco_enfoque_investigacion'      => 'nullable|string|max:50',
            'pco_metodologia_investigacion'  => 'required|string|max:150',
            'pco_area_comunidad'             => 'nullable|string|max:150',
            'pco_id_tpr'                     => 'required|exists:tipo_proyecto,tpr_id',
            'pco_id_mpr'                     => 'required|exists:modalidad_proyecto,mpr_id',
            'pco_id_pco_previo'              => 'nullable|exists:proyecto_comunidad,pco_id',
        ], [
            'pco_id_com.required'                       => 'Debes seleccionar una comunidad del catálogo oficial.',
            'rco_cedula.required'                       => 'La cédula del responsable comunitario es obligatoria.',
            'rco_cedula.regex'                          => 'La cédula del responsable debe tener formato válido (ej. V-12345678 o E-82123456).',
            'rco_rif.required'                          => 'El RIF del responsable comunitario es obligatorio.',
            'rco_rif.regex'                             => 'El RIF debe tener formato válido (ej. J-12345678-9 o V-123456789).',
            'rco_nombre.required'                       => 'El nombre del responsable comunitario es obligatorio.',
            'rco_telefono.required'                     => 'El teléfono del responsable comunitario es obligatorio.',
            'rco_telefono.regex'                        => 'El teléfono debe contener únicamente dígitos numéricos (7 a 15 dígitos).',
            'rco_email.required'                        => 'El correo electrónico del responsable comunitario es obligatorio.',
            'rco_email.email'                           => 'El correo electrónico del responsable no tiene un formato válido.',
            'rco_cargo.required'                        => 'El cargo comunitario es obligatorio y debe seleccionarse del catálogo.',
            'pco_resumen.required'                      => 'El resumen del proyecto es obligatorio.',
            'pco_resumen.min'                           => 'El resumen debe tener al menos 10 caracteres.',
            'pco_proceso_investigacion.required'        => 'El proceso de investigación es obligatorio.',
            'pco_tipo_investigacion.required'           => 'El tipo de investigación es obligatorio.',
            'pco_metodologia_investigacion.required'    => 'La metodología empleada es obligatoria.',
            'pco_id_tpr.required'                       => 'El tipo de proyecto / línea es obligatorio.',
            'pco_id_mpr.required'                       => 'La modalidad del proyecto es obligatoria.',
        ]);

        // Validar cargo comunitario contra catálogo cerrado
        $cargoLower = mb_strtolower(trim($request->rco_cargo), 'UTF-8');
        $cargoCatalogo = \App\Models\CatalogoCargoComunitario::where('ccc_status', true)
            ->whereRaw('LOWER(TRIM(ccc_nombre)) = ?', [$cargoLower])
            ->first();

        if (!$cargoCatalogo) {
            return back()->withErrors([
                'rco_cargo' => 'El cargo seleccionado no existe en el catálogo oficial. Si falta un cargo, regístralo con el botón "+ Nuevo Cargo".',
            ]);
        }

        $trayectoNum = (int) ($equipo->equ_id_tra ?: ($equipo->trayecto?->tra_numero ?: 1));
        $idTipoProyecto = (int) ($request->pco_id_tpr ?: \App\Models\TipoProyecto::obtenerIdPorTrayecto($trayectoNum));
        $reglas = app(\App\Services\DetectorDuplicidadService::class)->validarReglasModalidad(
            (int) $request->pco_id_com,
            (int) $request->pco_id_mpr,
            $request->pco_id_pco_previo ? (int) $request->pco_id_pco_previo : null,
            (int) $equipo->equ_id,
            $trayectoNum,
            $request->pco_justificacion_duplicidad,
            $idTipoProyecto,
            $equipo->equ_titulo
        );

        if (!$reglas['es_valido']) {
            return back()->withErrors([
                $reglas['campo_error'] ?? 'pco_id_com' => $reglas['mensaje_error'],
            ]);
        }
        $pcoIdPrevioValidado = $reglas['pco_id_previo'];
        $alertaAmarillaModalidad = $reglas['alerta_amarilla'];

        \DB::transaction(function () use ($request, $equipo, $lider, $pcoIdPrevioValidado, $cargoCatalogo) {
            $comunidadId = (int) $request->pco_id_com;

            // Registrar / actualizar vocero o responsable comunitario (cédula con compatibilidad V-/E-, sin duplicar)
            $partesNombre = preg_split('/\s+/', trim($request->rco_nombre));
            $primerNombre = $partesNombre[0] ?? trim($request->rco_nombre);
            $primerApellido = trim($request->rco_apellido ?: ($partesNombre[1] ?? 'Comunitario'));

            $cedFormateada = \App\Models\Usuario::formatearCedula($request->rco_cedula);
            $rifFormateado = mb_strtoupper(trim($request->rco_rif), 'UTF-8');
            $persona = \App\Models\Usuario::whereIn('usu_cedula', \App\Models\Usuario::variantesCedula($request->rco_cedula))->first();
            if (!$persona) {
                $persona = \App\Models\Usuario::create([
                    'usu_cedula'          => $cedFormateada,
                    'usu_rif'             => $rifFormateado,
                    'usu_primer_nombre'   => $primerNombre,
                    'usu_primer_apellido' => $primerApellido,
                    'usu_telefono'        => trim($request->rco_telefono),
                    'usu_email'           => trim($request->rco_email),
                    'usu_tiene_acceso'    => false,
                    'usu_status'          => true,
                    'usu_id_usu_created'  => $lider->usu_id,
                ]);
            }

            $persona->update([
                'usu_rif'      => $rifFormateado,
                'usu_telefono' => trim($request->rco_telefono),
                'usu_email'    => trim($request->rco_email),
            ]);

            \App\Models\ResponsableComunidad::where('rco_id_com', $comunidadId)
                ->where('rco_status', true)
                ->update(['rco_status' => false, 'rco_fecha_fin' => now()->toDateString()]);

            \App\Models\ResponsableComunidad::create([
                'rco_id_usu'         => $persona->usu_id,
                'rco_id_com'         => $comunidadId,
                'rco_fecha_inicio'   => now()->toDateString(),
                'rco_status'         => true,
                'rco_id_usu_created' => $lider->usu_id,
            ]);

            \App\Models\PersonaCargo::where('pca_id_usu', $persona->usu_id)
                ->where('pca_status', true)
                ->update(['pca_status' => false, 'pca_fecha_fin' => now()->toDateString()]);

            \App\Models\PersonaCargo::create([
                'pca_cargo'          => $cargoCatalogo->ccc_nombre,
                'pca_fecha_inicio'   => now()->toDateString(),
                'pca_status'         => true,
                'pca_id_usu'         => $persona->usu_id,
                'pca_id_usu_created' => $lider->usu_id,
            ]);

            // Determinar automáticamente la Línea y el Enfoque según Trayecto y paridad de Sección
            $equipo->loadMissing('seccion');
            $semestreNum = (int) ($equipo->seccion?->sec_semestre ?? 0);
            if ($semestreNum <= 0 && !empty($equipo->seccion?->sec_codigo)) {
                $digitoSem = (int) substr(preg_replace('/\D/', '', (string) $equipo->seccion->sec_codigo), 0, 1);
                $semestreNum = $digitoSem > 0 ? $digitoSem : 1;
            }
            $enfoqueAutomatico = ($semestreNum > 0 && $semestreNum % 2 === 0) ? 'Cuantitativo' : 'Cualitativo';

            $trayectoNum = (int) ($equipo->equ_id_tra ?: ($equipo->trayecto?->tra_numero ?: 1));
            $tprIdAuto = \App\Models\TipoProyecto::obtenerIdPorTrayecto($trayectoNum);
            $lineaNombreAuto = \App\Models\TipoProyecto::obtenerNombrePorTrayecto($trayectoNum);

            // Crear o actualizar el proyecto del equipo como "Pendiente de Aprobación Docente"
            $datosPco = [
                'pco_id_com'                     => $comunidadId,
                'pco_id_tpr'                     => $tprIdAuto,
                'pco_linea_investigacion'        => $lineaNombreAuto,
                'pco_id_mpr'                     => $request->pco_id_mpr,
                'pco_id_pco_previo'              => $pcoIdPrevioValidado,
                'pco_justificacion_duplicidad'   => $request->pco_justificacion_duplicidad ? trim($request->pco_justificacion_duplicidad) : null,
                'pco_resumen'                    => trim($request->pco_resumen),
                'pco_proceso_investigacion'      => trim($request->pco_proceso_investigacion),
                'pco_tipo_investigacion'         => trim($request->pco_tipo_investigacion),
                'pco_enfoque_investigacion'      => $enfoqueAutomatico,
                'pco_metodologia_investigacion'  => trim($request->pco_metodologia_investigacion),
                'pco_area_comunidad'             => trim((string) ($request->pco_area_comunidad ?? '')),
                'pco_fecha_limite'       => $equipo->proyectoComunidad?->pco_fecha_limite ?: now()->addMonths(6)->toDateString(),
                'pco_comunidad_aprobada' => false,
                'pco_estado_postulacion' => 'pendiente_aprobacion',
                'pco_fecha_aprobacion'   => null,
                'pco_id_usu_aprobado'    => null,
                'pco_status'             => true,
                'pco_id_usu_updated'     => $lider->usu_id,
            ];

            if ($equipo->proyectoComunidad) {
                $equipo->proyectoComunidad->update($datosPco);
            } else {
                $datosPco['pco_id_equ'] = $equipo->equ_id;
                $datosPco['pco_id_usu_created'] = $lider->usu_id;
                \App\Models\ProyectoComunidad::create($datosPco);
            }

            // Notificar al Docente de Proyecto de la sección
            if ($equipo->equ_id_sec) {
                $profesoresIds = \App\Models\ProfesorSeccion::where('pse_id_sec', $equipo->equ_id_sec)
                    ->where('pse_status', true)
                    ->pluck('pse_id_usu');

                $tipoNotif = \App\Models\TipoNotificacion::first()?->tno_id ?? 1;

                foreach ($profesoresIds as $profId) {
                    Notificacion::create([
                        'not_id_usu'           => $profId,
                        'not_id_tno'           => $tipoNotif,
                        'not_id_equ'           => $equipo->equ_id,
                        'not_mensaje'          => "El equipo {$equipo->equ_codigo} postuló sus datos comunitarios y espera tu aprobación para habilitar entregables y Carta de Presentación.",
                        'not_url'              => '/profesor/equipos',
                        'not_leida'            => false,
                        'not_fecha_generacion' => now(),
                    ]);
                }
            }
        });

        $redirect = back()->with('success', 'Postulación comunitaria enviada exitosamente. Estado actual: Pendiente de Aprobación Docente.');
        if ($alertaAmarillaModalidad) {
            $redirect->with('warning', $alertaAmarillaModalidad);
        }
        return $redirect;
    }
    public function descargarCarta($id)
    {
        $lider = auth()->user();

        $integrante = \App\Models\EquipoIntegrante::where('ein_id_usu', $lider->usu_id)
            ->where('ein_es_lider', true)
            ->where('ein_status', true)
            ->first();

        if (!$integrante) abort(403, 'No tienes equipo asignado.');

        $equipo = \App\Models\Equipo::where('equ_id', $integrante->ein_id_equ)
            ->where('equ_status', true)
            ->firstOrFail();

        $carta = \App\Models\CartaPresentacion::where('cpr_id', $id)
            ->whereHas('proyectoComunidad', fn($q) =>
                $q->where('pco_id_equ', $equipo->equ_id)
            )
            ->whereNotNull('cpr_fecha_aprobacion')
            ->firstOrFail();
        try {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.carta_presentacion', [
                'carta'       => $carta->load([
                    'proyectoComunidad.comunidad',
                    'proyectoComunidad.equipo.integrantes.usuario',
                    'proyectoComunidad.equipo.seccion',
                    'proyectoComunidad.equipo.trayecto',
                ]),
                'proyecto'    => $carta->proyectoComunidad, // AGREGA ESTA LÍNEA
                'coordinador' => \App\Models\Usuario::whereHas('roles', fn($q) =>
                    $q->where('rol_nombre', 'coordinador')
                )->first(),
            ])->setPaper('letter', 'portrait');

            return $pdf->download("carta-presentacion-{$equipo->codigo_archivo}.pdf");
        } catch (\Exception $e) {
            return back()->withErrors(['carta' => 'Error al generar el PDF: '.$e->getMessage()]);
        }
    }

    public function registrarResponsable(\Illuminate\Http\Request $request)
    {
        $lider = auth()->user();

        $integrante = \App\Models\EquipoIntegrante::where('ein_id_usu', $lider->usu_id)
            ->where('ein_es_lider', true)->where('ein_status', true)->first();
        if (!$integrante) {
            return back()->withErrors(['equipo' => 'No tienes equipo asignado.']);
        }

        $equipo = \App\Models\Equipo::with('proyectoComunidad')->findOrFail($integrante->ein_id_equ);
        if (!$equipo->proyectoComunidad) {
            return back()->withErrors(['proyecto' => 'Tu equipo no tiene proyecto asignado.']);
        }

        $request->validate([
            'rco_cedula'       => ['required', 'regex:/^(V|E)-?[0-9]{6,10}$/i'],
            'rco_rif'          => ['required', 'regex:/^(J|G|V|E|P)-?[0-9]{8,9}(-[0-9])?$/i'],
            'rco_nombre'       => 'required|string|max:50',
            'rco_apellido'     => 'required|string|max:50',
            'rco_cargo'        => 'required|string|max:120',
            'rco_telefono'     => 'required|regex:/^\d{7,15}$/',
            'rco_email'        => 'required|email|max:150',
        ], [
            'rco_cedula.required'   => 'La cédula del responsable es obligatoria.',
            'rco_cedula.regex'      => 'La cédula del responsable debe tener formato válido (ej. V-12345678 o E-82123456).',
            'rco_rif.required'      => 'El RIF del responsable es obligatorio.',
            'rco_rif.regex'         => 'El RIF debe tener formato válido (ej. J-12345678-9 o V-123456789).',
            'rco_nombre.required'   => 'El nombre es obligatorio.',
            'rco_apellido.required' => 'El apellido es obligatorio.',
            'rco_cargo.required'    => 'El cargo comunitario es obligatorio.',
            'rco_telefono.required' => 'El teléfono es obligatorio.',
            'rco_telefono.regex'    => 'El teléfono debe contener únicamente dígitos numéricos (7 a 15 dígitos).',
            'rco_email.required'    => 'El correo electrónico es obligatorio.',
            'rco_email.email'       => 'El correo electrónico no tiene un formato válido.',
        ]);

        $cargoLower = mb_strtolower(trim($request->rco_cargo), 'UTF-8');
        $cargoCatalogo = \App\Models\CatalogoCargoComunitario::where('ccc_status', true)
            ->whereRaw('LOWER(TRIM(ccc_nombre)) = ?', [$cargoLower])
            ->first();

        if (!$cargoCatalogo) {
            return back()->withErrors([
                'rco_cargo' => 'El cargo seleccionado no pertenece al catálogo oficial. Regístralo primero con "+ Nuevo Cargo".',
            ]);
        }

        $existente = \App\Models\Usuario::whereIn('usu_cedula', \App\Models\Usuario::variantesCedula($request->rco_cedula))->first();
        if ($existente && $existente->usu_tiene_acceso) {
            return back()->withErrors(['rco_cedula' => 'Esa cédula pertenece a un usuario con acceso al sistema.']);
        }

        \DB::transaction(function () use ($request, $equipo, $lider, $cargoCatalogo, $existente) {
            $cedFormateada = \App\Models\Usuario::formatearCedula($request->rco_cedula);
            $rifFormateado = mb_strtoupper(trim($request->rco_rif), 'UTF-8');
            $persona = $existente ?: \App\Models\Usuario::create([
                'usu_cedula'          => $cedFormateada,
                'usu_rif'             => $rifFormateado,
                'usu_primer_nombre'   => trim($request->rco_nombre),
                'usu_primer_apellido' => trim($request->rco_apellido),
                'usu_telefono'        => trim($request->rco_telefono),
                'usu_email'           => trim($request->rco_email),
                'usu_tiene_acceso'    => false,
                'usu_status'          => true,
                'usu_id_usu_created'  => $lider->usu_id,
            ]);

            $persona->update([
                'usu_rif'      => $rifFormateado,
                'usu_telefono' => trim($request->rco_telefono),
                'usu_email'    => trim($request->rco_email),
            ]);

            $comunidadId = $equipo->proyectoComunidad->pco_id_com;

            \App\Models\ResponsableComunidad::where('rco_id_com', $comunidadId)->where('rco_status', true)
                ->update(['rco_status' => false, 'rco_fecha_fin' => now()->toDateString()]);

            $fechaInicioResp = now()->toDateString();

            \App\Models\ResponsableComunidad::create([
                'rco_id_usu'         => $persona->usu_id,
                'rco_id_com'         => $comunidadId,
                'rco_fecha_inicio'   => $fechaInicioResp,
                'rco_status'         => true,
                'rco_id_usu_created' => $lider->usu_id,
            ]);

            \App\Models\PersonaCargo::where('pca_id_usu', $persona->usu_id)->where('pca_status', true)
                ->update(['pca_status' => false, 'pca_fecha_fin' => $fechaInicioResp]);

            \App\Models\PersonaCargo::create([
                'pca_cargo'          => $cargoCatalogo->ccc_nombre,
                'pca_fecha_inicio'   => $fechaInicioResp,
                'pca_status'         => true,
                'pca_id_usu'         => $persona->usu_id,
                'pca_id_usu_created' => $lider->usu_id,
            ]);
        });

        return back()->with('success', 'Responsable de la comunidad registrado correctamente.');
    }

    public function eliminarResponsable($id)
    {
        $equipo = $this->getEquipo();
        abort_unless($equipo?->proyectoComunidad, 403);

        $responsable = \App\Models\ResponsableComunidad::where('rco_id', $id)
            ->where('rco_id_com', $equipo->proyectoComunidad->pco_id_com)->firstOrFail();

        $responsable->update(['rco_status' => false, 'rco_fecha_fin' => now()->toDateString()]);

        return back()->with('success', 'Responsable eliminado correctamente.');
    }

    public function registrarTutor(\Illuminate\Http\Request $request)
    {
        $lider = auth()->user();

        $integrante = \App\Models\EquipoIntegrante::where('ein_id_usu', $lider->usu_id)
            ->where('ein_es_lider', true)
            ->where('ein_status', true)
            ->first();

        if (!$integrante) {
            return back()->withErrors(['equipo' => 'No tienes equipo asignado.']);
        }

        $request->validate([
            'tut_cedula'                 => ['required', 'regex:/^(V|E)-?[0-9]{6,10}$/i'],
            'tut_nombre'                 => 'nullable|string|max:60',
            'tut_apellido'               => 'nullable|string|max:60',
            'tut_telefono'               => 'nullable|string|max:25',
            'tut_email'                  => 'nullable|email|max:150',
            'tut_formacion_especialidad' => 'nullable|string|max:150',
        ], [
            'tut_cedula.required' => 'La cédula del tutor es obligatoria.',
            'tut_cedula.regex'    => 'La cédula del tutor debe tener formato válido (ej. V-12345678 o E-82123456).',
            'tut_email.email'     => 'El correo electrónico del tutor no es válido.',
        ]);

        $cedFormateada = \App\Models\Usuario::formatearCedula($request->tut_cedula);
        $usuario = \App\Models\Usuario::whereIn('usu_cedula', \App\Models\Usuario::variantesCedula($request->tut_cedula))->first();

        $esProfesorInterno = $usuario
            ? \App\Models\UsuarioRol::where('uro_id_usu', $usuario->usu_id)
                ->where('uro_status', true)
                ->whereHas('rol', fn($q) => $q->where('rol_nombre', 'profesor_proyecto'))
                ->exists()
            : false;

        if (!$esProfesorInterno) {
            // Tutor externo o no registrado en el sistema: exigir formación/especialidad/perfil profesional sin cargo interno
            if (empty(trim((string) $request->tut_formacion_especialidad)) && empty($usuario?->usu_formacion_profesional)) {
                return back()->withErrors([
                    'tut_formacion_especialidad' => 'Para un tutor externo debes indicar su formación, especialidad o perfil profesional.',
                ]);
            }
            if (!$usuario && (empty(trim((string) $request->tut_nombre)) || empty(trim((string) $request->tut_apellido)))) {
                return back()->withErrors([
                    'tut_nombre' => 'Para registrar un tutor externo nuevo debes ingresar su nombre y apellido.',
                ]);
            }

            $formacion = trim((string) ($request->tut_formacion_especialidad ?: $usuario?->usu_formacion_profesional));
            if (!$usuario) {
                $usuario = \App\Models\Usuario::create([
                    'usu_cedula'                => $cedFormateada,
                    'usu_primer_nombre'         => trim($request->tut_nombre),
                    'usu_primer_apellido'       => trim($request->tut_apellido),
                    'usu_telefono'              => $request->tut_telefono ? trim($request->tut_telefono) : null,
                    'usu_email'                 => $request->tut_email ? trim($request->tut_email) : null,
                    'usu_formacion_profesional' => $formacion,
                    'usu_es_tutor_externo'      => true,
                    'usu_tiene_acceso'          => false,
                    'usu_status'                => true,
                    'usu_id_usu_created'        => $lider->usu_id,
                ]);
            } else {
                $usuario->update([
                    'usu_formacion_profesional' => $formacion,
                    'usu_es_tutor_externo'      => true,
                    'usu_telefono'              => $request->tut_telefono ? trim($request->tut_telefono) : $usuario->usu_telefono,
                    'usu_email'                 => $request->tut_email ? trim($request->tut_email) : $usuario->usu_email,
                ]);
            }
        }

        // Desactivar tutor anterior si existe
        \App\Models\Tutor::where('tut_id_equ', $integrante->ein_id_equ)
            ->where('tut_status', true)
            ->update(['tut_status' => false]);

        \App\Models\Tutor::create([
            'tut_id_equ'                 => $integrante->ein_id_equ,
            'tut_id_usu'                 => $usuario->usu_id,
            'tut_es_externo'             => !$esProfesorInterno,
            'tut_formacion_especialidad' => !$esProfesorInterno ? ($usuario->usu_formacion_profesional ?: trim((string) $request->tut_formacion_especialidad)) : null,
            'tut_status'                 => true,
            'tut_id_usu_created'         => $lider->usu_id,
        ]);

        return back()->with('success', $esProfesorInterno ? 'Tutor institucional asignado correctamente.' : 'Tutor externo registrado y asignado correctamente.');
    }

    public function historialAcademico()
    {
        $equipo = $this->getEquipo();
        if (!$equipo) {
            return redirect()->route('lider.dashboard');
        }

        $equipoCompleto = Equipo::with([
            'seccion.trayecto.pnf',
            'trayecto',
            'integrantes.usuario',
            'proyectoComunidad.comunidad',
            'proyectoComunidad.tipoProyecto',
            'proyectoComunidad.modalidad',
            'puntosControl.seguimientos.asistencias.usuario',
            'puntosControl.jurados.usuario',
            'entregables.tipoEntregable',
            'entregables.puntoControl',
            'socializaciones.tipoSocializacion',
            'socializaciones.jurados.usuario',
            'socializaciones.integrantes.usuario',
            'resultadoProyecto.estadoProyecto',
        ])->find($equipo->equ_id);

        return Inertia::render('Lider/HistorialAcademico', [
            'equipo' => $equipoCompleto,
        ]);
    }

    public function cambiarPassword(Request $request)
    {
        $user = auth()->user();
        abort_unless($user && $user->esLider(), 403);

        $request->validate([
            'password_actual' => 'required|string',
            'password'        => 'required|string|min:6|confirmed',
        ], [
            'password_actual.required' => 'Debes ingresar tu contraseña actual (por defecto tu cédula).',
            'password.required'        => 'Debes ingresar la nueva contraseña.',
            'password.min'             => 'La nueva contraseña debe tener al menos 6 caracteres.',
            'password.confirmed'       => 'La confirmación de contraseña no coincide.',
        ]);

        if (!\Illuminate\Support\Facades\Hash::check($request->password_actual, $user->usu_password)) {
            return back()->withErrors([
                'password_actual' => 'La contraseña actual no es correcta.',
            ]);
        }

        if (trim($request->password) === trim((string) $user->usu_cedula)) {
            return back()->withErrors([
                'password' => 'La nueva contraseña no puede ser igual a tu número de cédula.',
            ]);
        }

        $user->update([
            'usu_password'       => \Illuminate\Support\Facades\Hash::make($request->password),
            'usu_id_usu_updated' => $user->usu_id,
        ]);

        return back()->with('success', 'Contraseña actualizada correctamente.');
    }

    public function descargarPaqueteCierre()
    {
        $equipo = $this->getEquipo();
        abort_unless($equipo, 404, 'No tienes un equipo asignado.');

        $trayectoNum = (int) ($equipo->equ_id_tra ?: ($equipo->trayecto?->tra_numero ?: 1));
        $socAprobada = \App\Models\Socializacion::where('soc_id_equ', $equipo->equ_id)
            ->where(function ($q) use ($trayectoNum) {
                $q->whereHas('tipoSocializacion', fn($sq) => $sq->where('tso_orden', 2));
                if ($trayectoNum === 1) {
                    $q->orWhereHas('tipoSocializacion', fn($sq) => $sq->whereRaw('LOWER(tso_nombre) LIKE ?', ['%alfabet%']));
                }
            })
            ->where('soc_aprobado', true)
            ->exists();

        abort_unless($socAprobada, 403, 'El paquete ZIP para el Repositorio Institucional se habilita al aprobar la Socialización Final.');

        return app(\App\Http\Controllers\Coordinador\EquipoController::class)->generarPaqueteCierre($equipo->equ_id);
    }

    private function verificarPermisoAutoevaluacion(\App\Models\Equipo $equipo, ?int $usuId = null): array
    {
        $preSoc = \App\Models\Socializacion::where('soc_id_equ', $equipo->equ_id)
            ->where('soc_status', true)
            ->whereHas('tipoSocializacion', fn($q) => $q->where('tso_orden', 1))
            ->latest('soc_id')
            ->first();

        if (!$preSoc || !$preSoc->soc_apto) {
            return [
                false,
                'Autoevaluación bloqueada: El docente aún no ha aprobado la Pre-socialización (condición Apto) del equipo.',
            ];
        }

        if ($usuId) {
            $integSoc = \App\Models\IntegranteSocializacion::where('iso_id_soc', $preSoc->soc_id)
                ->where('iso_id_usu', $usuId)
                ->first();
            if ($integSoc && $integSoc->iso_avanza === false) {
                return [
                    false,
                    'Autoevaluación bloqueada: Tu condición individual en la Pre-socialización figura como No Avanza a Socialización Final.',
                ];
            }
        }

        $socFinal = \App\Models\Socializacion::where('soc_id_equ', $equipo->equ_id)
            ->where('soc_status', true)
            ->whereHas('tipoSocializacion', fn($q) => $q->where('tso_orden', 2))
            ->exists();

        if (!$socFinal) {
            return [
                false,
                'Autoevaluación bloqueada: La Socialización Final del equipo aún no ha sido habilitada/programada por el docente.',
            ];
        }

        return [true, null];
    }

    public function autoevaluacion()
    {
        $equipo = $this->getEquipo();
        if (!$equipo) {
            return redirect()->route('lider.dashboard')->with('error', 'No tienes un equipo activo asignado.');
        }

        [$autoevaluacionHabilitada, $motivoBloqueoAutoevaluacion] = $this->verificarPermisoAutoevaluacion($equipo, auth()->id());

        $trayecto = max(1, min(4, (int) ($equipo->equ_id_tra ?: ($equipo->trayecto?->tra_numero ?: 1))));
        $instSvc = app(\App\Services\InstrumentosPstService::class);
        $plantilla = $instSvc->obtenerPlantilla($trayecto, 'estudiante', 'autoevaluacion');

        $proyecto = $equipo->proyectoComunidad;
        $respuestasGuardadas = [];
        $consolidado100 = null;

        if ($proyecto) {
            $reg = \Illuminate\Support\Facades\DB::table('evaluacion_instrumento_respuestas')
                ->where('einst_id_proyecto', $proyecto->pco_id)
                ->where('einst_actor', 'estudiante')
                ->where('einst_codigo_instrumento', 'autoevaluacion')
                ->first();

            if ($reg && $reg->einst_respuestas_individuales) {
                $respuestasGuardadas = json_decode($reg->einst_respuestas_individuales, true) ?: [];
            }

            $consolidado100 = $instSvc->calcularConsolidado100PorEstudiante(
                (int) $proyecto->pco_id,
                (int) $equipo->equ_id,
                $trayecto
            );
        }

        return Inertia::render('Lider/Autoevaluacion', [
            'equipo'                     => $equipo,
            'proyecto'                   => $proyecto,
            'trayecto'                   => $trayecto,
            'plantilla'                  => $plantilla,
            'integrantes'                => $equipo->integrantes->map(fn($i) => [
                'usu_id'          => $i->ein_id_usu,
                'cedula'          => $i->usuario?->usu_cedula,
                'nombre_completo' => trim(($i->usuario?->usu_primer_nombre ?? '') . ' ' . ($i->usuario?->usu_primer_apellido ?? '')),
                'es_lider'        => (bool) $i->ein_es_lider,
            ])->values(),
            'respuestasGuardadas'        => $respuestasGuardadas,
            'consolidado100'             => $consolidado100,
            'actaCerrada'                => $equipo->estaCerradoPorActa(),
            'autoevaluacionHabilitada'   => $autoevaluacionHabilitada,
            'motivoBloqueoAutoevaluacion'=> $motivoBloqueoAutoevaluacion,
            'plantillasPdf'              => $instSvc->listarPlantillasDelTrayecto($trayecto),
        ]);
    }

    public function guardarAutoevaluacion(Request $request)
    {
        $equipo = $this->getEquipo();
        if (!$equipo || !$equipo->proyectoComunidad) {
            return back()->withErrors(['equipo' => 'El equipo aún no tiene un proyecto comunitario vinculado.']);
        }

        [$autoevaluacionHabilitada, $motivoBloqueo] = $this->verificarPermisoAutoevaluacion($equipo, auth()->id());
        if (!$autoevaluacionHabilitada) {
            return back()->withErrors(['error' => $motivoBloqueo]);
        }

        if ($equipo->estaCerradoPorActa()) {
            return back()->withErrors(['error' => 'Modo Solo Lectura: El Acta Final ya fue cerrada y no se pueden modificar autoevaluaciones.']);
        }

        $request->validate([
            'respuestas_individuales' => 'required|array|min:1',
            'observaciones'           => 'nullable|string|max:1500',
        ]);

        $trayecto = max(1, min(4, (int) ($equipo->equ_id_tra ?: ($equipo->trayecto?->tra_numero ?: 1))));
        $user = auth()->user();

        try {
            app(\App\Services\EvaluacionTrayectoService::class)->guardarInstrumentoOficial([
                'id_proyecto'             => $equipo->proyectoComunidad->pco_id,
                'id_equipo'               => $equipo->equ_id,
                'trayecto'                => $trayecto,
                'actor'                   => 'estudiante',
                'codigo_instrumento'      => 'autoevaluacion',
                'id_evaluador_usu'        => $user?->usu_id,
                'nombre_evaluador'        => trim(($user?->usu_primer_nombre ?? '') . ' ' . ($user?->usu_primer_apellido ?? '')),
                'cedula_evaluador'        => $user?->usu_cedula,
                'respuestas_grupales'     => [],
                'respuestas_individuales' => $request->input('respuestas_individuales', []),
                'observaciones'           => $request->input('observaciones', ''),
                'es_transcripcion_fisica' => false,
            ]);
        } catch (\Throwable $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }

        return back()->with('success', 'Autoevaluación estudiantil (10%) guardada y consolidada correctamente.');
    }

    /**
     * Crea un cargo comunitario directamente desde el formulario del Líder,
     * evitando bloqueos por falta de opciones en el catálogo cerrado.
     */
    public function crearCargoRapido(Request $request)
    {
        $request->validate([
            'nombre' => 'required|string|min:3|max:120',
        ], [
            'nombre.required' => 'El nombre del cargo comunitario es obligatorio.',
            'nombre.min'      => 'El cargo debe tener al menos 3 caracteres.',
        ]);

        $nombre = trim(preg_replace('/\s+/', ' ', (string) $request->input('nombre')));
        $lower  = mb_strtolower($nombre, 'UTF-8');

        if (in_array($lower, ['otro', 'otros', 'otra', 'otras', 'ninguno', 'n/a'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Ingresa un nombre de cargo específico en lugar de una etiqueta genérica.',
            ], 422);
        }

        $existente = \App\Models\CatalogoCargoComunitario::whereRaw('LOWER(TRIM(ccc_nombre)) = ?', [$lower])->first();
        if ($existente) {
            if (!$existente->ccc_status) {
                $existente->update(['ccc_status' => true]);
            }
            return response()->json([
                'success' => true,
                'id'      => $existente->ccc_id,
                'nombre'  => $existente->ccc_nombre,
                'message' => 'El cargo ya existía en el catálogo y fue seleccionado.',
            ]);
        }

        $nuevo = \App\Models\CatalogoCargoComunitario::create([
            'ccc_nombre'         => $nombre,
            'ccc_status'         => true,
            'ccc_id_usu_created' => auth()->id(),
        ]);

        return response()->json([
            'success' => true,
            'id'      => $nuevo->ccc_id,
            'nombre'  => $nuevo->ccc_nombre,
            'message' => 'Cargo comunitario registrado y seleccionado en el formulario.',
        ]);
    }
}