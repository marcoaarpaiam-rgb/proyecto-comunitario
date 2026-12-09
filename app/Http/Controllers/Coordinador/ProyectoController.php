<?php

namespace App\Http\Controllers\Coordinador;

use App\Http\Controllers\Controller;
use App\Models\ProyectoComunidad;
use App\Models\Equipo;
use App\Models\Comunidad;
use App\Models\TipoProyecto;
use App\Models\ModalidadProyecto;
use App\Models\TipoBeneficiario;
use App\Models\ProyectoBeneficiario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ProyectoController extends Controller
{
    public function index()
    {
        return Inertia::render('Coordinador/Proyectos', [
            'proyectos' => ProyectoComunidad::with([
                'equipo.seccion',
                'equipo.trayecto',
                'comunidad',
                'tipoProyecto',
                'modalidad',
                'beneficiarios.tipoBeneficiario',
                'usuarioAprobador',
            ])->where('pco_status', true)
              ->whereNotNull('pco_id_com')
              ->whereHas('comunidad')
              ->get(),
            'equipos'      => Equipo::where('equ_status', true)
                ->with(['seccion', 'trayecto', 'integrantes'])->get(),
            'secciones'    => \App\Models\Seccion::where('sec_status', true)->with('trayecto')->orderBy('sec_codigo')->get(),
            'trayectos'    => \App\Models\Trayecto::where('tra_status', true)->orderBy('tra_numero')->get(),
            'comunidades'  => Comunidad::where('com_status', true)
                ->with([
                    'proyectos.equipo.seccion',
                    'proyectos.equipo.trayecto',
                    'proyectos.equipo.integrantes',
                    'proyectos.resultadoProyecto.estadoProyecto',
                ])
                ->get(),
            'tipos'        => TipoProyecto::where('tpr_status', true)->get(),
            'modalidades'  => ModalidadProyecto::where('mpr_status', true)->get(),
            'beneficiarios'=> TipoBeneficiario::where('tbe_status', true)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'pco_id_equ'      => 'required|exists:equipo,equ_id',
            'pco_id_com'      => 'required|exists:comunidad,com_id',
            'pco_id_tpr'      => 'required|exists:tipo_proyecto,tpr_id',
            'pco_id_mpr'      => 'required|exists:modalidad_proyecto,mpr_id',
            'pco_resumen'                   => 'required|string|max:150',
            'pco_proceso_investigacion'     => 'required|string|max:150',
            'pco_tipo_investigacion'        => 'required|string|max:150',
            'pco_enfoque_investigacion'     => 'required|in:Cuantitativo,Cualitativo',
            'pco_metodologia_investigacion' => 'required|string|max:150',
            'pco_id_pco_previo'             => 'nullable|exists:proyecto_comunidad,pco_id',
            'pco_fecha_limite'              => 'required|date|after:today',
            'beneficiarios'   => 'sometimes|array',
            'beneficiarios.*.tbe_id'   => 'required|exists:tipo_beneficiario,tbe_id',
            'beneficiarios.*.cantidad' => 'required|integer|min:1|max:10000',
        ], [
            'pco_id_equ.required'              => 'El equipo es obligatorio.',
            'pco_id_com.required'              => 'La comunidad es obligatoria.',
            'pco_id_tpr.required'              => 'La línea de investigación es obligatoria.',
            'pco_id_mpr.required'              => 'La modalidad es obligatoria.',
            'pco_resumen.required'             => 'El resumen es obligatorio.',
            'pco_resumen.max'                  => 'El resumen no puede superar 150 caracteres.',
            'pco_fecha_limite.required'        => 'La fecha límite es obligatoria.',
            'pco_fecha_limite.after'           => 'La fecha límite debe ser posterior a hoy.',
            'beneficiarios.*.cantidad.max'     => 'La cantidad de beneficiarios no puede superar 10.000.',
            'beneficiarios.*.cantidad.min'     => 'La cantidad debe ser al menos 1.',
            'beneficiarios.*.cantidad.integer' => 'La cantidad debe ser un número entero.',
        ]);

        // Validación de reglas por modalidad + componente investigativo
        $equipoActual = Equipo::findOrFail($request->pco_id_equ);
        $trayNum = (int) ($equipoActual->equ_id_tra ?: ($equipoActual->trayecto?->tra_numero ?: 1));
        $justificacion = $request->justificacion_duplicidad ?? $request->pco_justificacion_duplicidad;

        $tprIdAuto = (int) ($request->pco_id_tpr ?: \App\Models\TipoProyecto::obtenerIdPorTrayecto($trayNum));
        $reglas = app(\App\Services\DetectorDuplicidadService::class)->validarReglasModalidad(
            (int) $request->pco_id_com,
            (int) $request->pco_id_mpr,
            $request->pco_id_pco_previo ? (int) $request->pco_id_pco_previo : null,
            (int) $request->pco_id_equ,
            $trayNum,
            $justificacion,
            $tprIdAuto,
            $equipoActual->equ_titulo
        );

        if (!$reglas['es_valido']) {
            return back()->withErrors([
                $reglas['campo_error'] ?? 'pco_id_com' => $reglas['mensaje_error'],
            ]);
        }

        $pcoIdPrevioValidado = $reglas['pco_id_previo'];
        $alertaAmarillaModalidad = $reglas['alerta_amarilla'];

        DB::transaction(function () use ($request, $equipoActual, $justificacion, $pcoIdPrevioValidado, &$proyecto) {
            $trayNum = (int) ($equipoActual?->equ_id_tra ?: 1);
            $tprIdAuto = \App\Models\TipoProyecto::obtenerIdPorTrayecto($trayNum);
            $lineaNombreAuto = \App\Models\TipoProyecto::obtenerNombrePorTrayecto($trayNum);

            $proyecto = ProyectoComunidad::create([
                'pco_id_equ'                     => $request->pco_id_equ,
                'pco_id_com'                     => $request->pco_id_com,
                'pco_id_tpr'                     => $tprIdAuto,
                'pco_id_mpr'                     => $request->pco_id_mpr,
                'pco_id_pco_previo'              => $pcoIdPrevioValidado,
                'pco_resumen'                    => $request->pco_resumen,
                'pco_proceso_investigacion'      => trim($request->pco_proceso_investigacion),
                'pco_tipo_investigacion'         => trim($request->pco_tipo_investigacion),
                'pco_enfoque_investigacion'      => $request->pco_enfoque_investigacion,
                'pco_metodologia_investigacion'  => trim($request->pco_metodologia_investigacion),
                'pco_justificacion_duplicidad'   => $justificacion,
                'pco_area_comunidad'  => $request->pco_area_comunidad,
                'pco_linea_investigacion' => $lineaNombreAuto,
                'pco_fecha_limite'    => $request->pco_fecha_limite,
                'pco_fecha_aprobacion' => now()->toDateString(),
                'pco_id_usu_aprobado'  => auth()->id(),
                'pco_status'          => true,
                'pco_id_usu_created'  => auth()->id(),
            ]);

            if ($request->beneficiarios) {
                foreach ($request->beneficiarios as $ben) {
                    ProyectoBeneficiario::create([
                        'pbe_id_pco'         => $proyecto->pco_id,
                        'pbe_id_tbe'         => $ben['tbe_id'],
                        'pbe_cantidad'       => $ben['cantidad'],
                        'pbe_id_usu_created' => auth()->id(),
                    ]);
                }
            }

            // Automatización: Inicializar los 2 semestres de evaluación del Trayecto
            if ($equipoActual) {
                app(\App\Services\EvaluacionTrayectoService::class)->inicializarRecorridoProyecto(
                    (int) $proyecto->pco_id,
                    (int) $equipoActual->equ_id,
                    (int) $equipoActual->equ_id_tra
                );
            }
        });

        $redirect = back()->with('success', 'Proyecto registrado correctamente y recorrido de evaluación inicializado.');
        if ($alertaAmarillaModalidad) {
            $redirect->with('warning', $alertaAmarillaModalidad);
        }
        return $redirect;
    }

    public function update(Request $request, $id)
    {
        $proyecto = ProyectoComunidad::findOrFail($id);

        $fechaActual = $proyecto->pco_fecha_limite
            ? substr((string) $proyecto->pco_fecha_limite, 0, 10)
            : null;

        $reglaFecha = ['nullable', 'date'];
        if ($request->filled('pco_fecha_limite') && $request->pco_fecha_limite !== $fechaActual) {
            $reglaFecha = ['nullable', 'date', 'after_or_equal:today'];
        }

        $request->validate([
            'pco_id_com'       => 'required|exists:comunidad,com_id',
            'pco_id_tpr'       => 'required|exists:tipo_proyecto,tpr_id',
            'pco_id_mpr'       => 'required|exists:modalidad_proyecto,mpr_id',
            'pco_resumen'      => 'required|string|max:150',
            'pco_fecha_limite' => $reglaFecha,
            'beneficiarios'    => 'sometimes|array',
            'beneficiarios.*.tbe_id'   => 'required|exists:tipo_beneficiario,tbe_id',
            'beneficiarios.*.cantidad' => 'required|integer|min:1|max:10000',
        ], [
            'pco_id_com.required'             => 'La comunidad es obligatoria.',
            'pco_id_tpr.required'             => 'La línea de investigación es obligatoria.',
            'pco_id_mpr.required'             => 'La modalidad es obligatoria.',
            'pco_resumen.required'            => 'El resumen es obligatorio.',
            'pco_resumen.max'                 => 'El resumen no puede superar 150 caracteres.',
            'pco_fecha_limite.after_or_equal' => 'La fecha límite no puede ser anterior a hoy.',
            'beneficiarios.*.cantidad.max'    => 'La cantidad de beneficiarios no puede superar 10.000.',
            'beneficiarios.*.cantidad.min'    => 'La cantidad debe ser al menos 1.',
            'beneficiarios.*.cantidad.integer'=> 'La cantidad debe ser un número entero.',
        ]);

        $justificacion = $request->justificacion_duplicidad ?? $request->pco_justificacion_duplicidad ?? $proyecto->pco_justificacion_duplicidad;

        $verificacion = app(\App\Services\DetectorDuplicidadService::class)->verificarCoincidencia(
            (int) $request->pco_id_com,
            $proyecto->equipo?->equ_titulo,
            (int) $proyecto->pco_id_equ,
            (int) $request->pco_id_tpr,
            $justificacion,
            (int) $request->pco_id_mpr
        );

        if (!$verificacion['es_valido']) {
            return back()->withErrors([
                'justificacion_duplicidad' => $verificacion['mensaje_error'],
                'pco_id_com'               => $verificacion['mensaje_error'],
            ]);
        }

        $trayNum = (int) ($proyecto->equipo?->equ_id_tra ?: 1);
        $tprIdAuto = \App\Models\TipoProyecto::obtenerIdPorTrayecto($trayNum);
        $lineaNombreAuto = \App\Models\TipoProyecto::obtenerNombrePorTrayecto($trayNum);

        $proyecto->update([
            'pco_id_com'                   => $request->pco_id_com,
            'pco_id_tpr'                   => $tprIdAuto,
            'pco_linea_investigacion'      => $lineaNombreAuto,
            'pco_id_mpr'                   => $request->pco_id_mpr,
            'pco_resumen'                  => $request->pco_resumen,
            'pco_justificacion_duplicidad' => $justificacion,
            'pco_fecha_limite'             => $request->pco_fecha_limite ?: $proyecto->pco_fecha_limite,
            'pco_id_usu_updated'           => auth()->id(),
        ]);

        if ($request->has('beneficiarios')) {
            ProyectoBeneficiario::where('pbe_id_pco', $proyecto->pco_id)->delete();
            foreach ($request->beneficiarios as $ben) {
                ProyectoBeneficiario::create([
                    'pbe_id_pco'         => $proyecto->pco_id,
                    'pbe_id_tbe'         => $ben['tbe_id'],
                    'pbe_cantidad'       => $ben['cantidad'],
                    'pbe_id_usu_created' => auth()->id(),
                ]);
            }
        }

        return back()->with('success', 'Proyecto actualizado correctamente.');
    }

    public function destroy($id)
    {
        $proyecto = ProyectoComunidad::findOrFail($id);
        $proyecto->update([
            'pco_status'         => false,
            'pco_id_usu_updated' => auth()->id(),
        ]);
        return back()->with('success', 'Proyecto desactivado.');
    }
}