<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\CatalogoCargoComunitario;
use App\Models\Comunidad;
use App\Models\Notificacion;
use App\Models\PersonaCargo;
use App\Models\ProfesorSeccion;
use App\Models\SolicitudCatalogo;
use App\Models\TipoNotificacion;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SolicitudCatalogoController extends Controller
{
    /**
     * Búsqueda rápida por cédula para autocompletar Responsables de Comunidad o Tutores.
     */
    public function buscarPorCedula(string $cedula)
    {
        $variantes = Usuario::variantesCedula($cedula);
        if (empty($variantes)) {
            return response()->json(['encontrado' => false, 'usuario' => null]);
        }

        $usuario = Usuario::whereIn('usu_cedula', $variantes)->first();
        if (!$usuario) {
            return response()->json(['encontrado' => false, 'usuario' => null]);
        }

        $esProfesor = $usuario->usuarioRoles()
            ->where('uro_status', true)
            ->whereHas('rol', fn($q) => $q->where('rol_nombre', 'profesor_proyecto'))
            ->exists();

        $cargoActual = PersonaCargo::where('pca_id_usu', $usuario->usu_id)
            ->where('pca_status', true)
            ->latest('pca_id')
            ->value('pca_cargo');

        return response()->json([
            'encontrado' => true,
            'usuario'    => [
                'usu_id'                    => $usuario->usu_id,
                'usu_cedula'                => Usuario::formatearCedula($usuario->usu_cedula),
                'usu_rif'                   => $usuario->usu_rif,
                'usu_primer_nombre'         => $usuario->usu_primer_nombre,
                'usu_primer_apellido'       => $usuario->usu_primer_apellido,
                'usu_telefono'              => $usuario->usu_telefono,
                'usu_email'                 => $usuario->usu_email,
                'usu_formacion_profesional' => $usuario->usu_formacion_profesional,
                'es_profesor'               => $esProfesor,
                'cargo_actual'              => $cargoActual,
            ],
        ]);
    }

    /**
     * El Líder solicita la creación de una nueva comunidad o cargo faltante en el catálogo.
     */
    public function solicitar(Request $request)
    {
        $user = auth()->user();
        abort_unless($user && $user->esLider(), 403);

        $request->validate([
            'sol_tipo'      => 'required|in:comunidad,cargo',
            'sol_nombre'    => 'required|string|max:150',
            'sol_ubicacion' => 'required_if:sol_tipo,comunidad|nullable|string|max:255',
            'sol_id_tor'    => 'required_if:sol_tipo,comunidad|nullable|exists:tipo_organizacion,tor_id',
        ], [
            'sol_tipo.required'         => 'El tipo de solicitud es obligatorio.',
            'sol_nombre.required'       => 'El nombre es obligatorio.',
            'sol_ubicacion.required_if' => 'La ubicación de la comunidad es obligatoria.',
            'sol_id_tor.required_if'    => 'El tipo de organización es obligatorio.',
        ]);

        $nombre = trim($request->sol_nombre);
        $nombreLower = mb_strtolower($nombre, 'UTF-8');

        if (in_array($nombreLower, ['otro', 'otros', 'otra', 'otras'], true)) {
            return back()->withErrors(['sol_nombre' => 'No se permiten solicitudes genéricas como "Otro" u "Otros".']);
        }

        if ($request->sol_tipo === 'comunidad') {
            if (Comunidad::whereRaw('LOWER(TRIM(com_nombre)) = ?', [$nombreLower])->exists()) {
                return back()->withErrors(['sol_nombre' => 'Esa comunidad ya existe en el catálogo. Selecciónala directamente del listado.']);
            }
        } else {
            if (CatalogoCargoComunitario::whereRaw('LOWER(TRIM(ccc_nombre)) = ?', [$nombreLower])->exists()) {
                return back()->withErrors(['sol_nombre' => 'Ese cargo ya existe en el catálogo. Selecciónalo directamente del listado.']);
            }
        }

        $yaPendiente = SolicitudCatalogo::where('sol_tipo', $request->sol_tipo)
            ->where('sol_estado', 'pendiente')
            ->whereRaw('LOWER(TRIM(sol_nombre)) = ?', [$nombreLower])
            ->exists();

        if ($yaPendiente) {
            return back()->withErrors(['sol_nombre' => 'Ya existe una solicitud pendiente con ese mismo nombre.']);
        }

        $integrante = \App\Models\EquipoIntegrante::where('ein_id_usu', $user->usu_id)
            ->where('ein_es_lider', true)
            ->where('ein_status', true)
            ->with('equipo')
            ->first();

        $solicitud = SolicitudCatalogo::create([
            'sol_tipo'               => $request->sol_tipo,
            'sol_nombre'             => $nombre,
            'sol_ubicacion'          => $request->sol_tipo === 'comunidad' ? trim((string) $request->sol_ubicacion) : null,
            'sol_id_tor'             => $request->sol_tipo === 'comunidad' ? $request->sol_id_tor : null,
            'sol_estado'             => 'pendiente',
            'sol_id_equ'             => $integrante?->ein_id_equ,
            'sol_id_usu_solicitante' => $user->usu_id,
        ]);

        // Notificar al profesor de la sección
        if ($integrante?->equipo?->equ_id_sec) {
            $profesoresIds = ProfesorSeccion::where('pse_id_sec', $integrante->equipo->equ_id_sec)
                ->where('pse_status', true)
                ->pluck('pse_id_usu');
            $tnoId = TipoNotificacion::first()?->tno_id ?? 1;
            $tipoLabel = $request->sol_tipo === 'comunidad' ? 'nueva comunidad' : 'nuevo cargo comunitario';
            foreach ($profesoresIds as $profId) {
                Notificacion::create([
                    'not_id_usu'           => $profId,
                    'not_id_tno'           => $tnoId,
                    'not_id_equ'           => $integrante->ein_id_equ,
                    'not_mensaje'          => "El equipo {$integrante->equipo->equ_codigo} solicitó crear {$tipoLabel}: \"{$nombre}\". Pendiente por aprobar o rechazar.",
                    'not_leida'            => false,
                    'not_fecha_generacion' => now(),
                ]);
            }
        }

        return back()->with('success', 'Solicitud enviada correctamente. Quedará disponible en el catálogo una vez sea aprobada por el Profesor o Coordinador.');
    }

    /**
     * Profesor o Coordinador aprueba la solicitud y crea automáticamente el registro en el catálogo.
     */
    public function aprobar(int $id)
    {
        $user = auth()->user();
        abort_unless($user && ($user->esCoordinador() || $user->esProfesor()), 403);

        $solicitud = SolicitudCatalogo::findOrFail($id);
        if ($solicitud->sol_estado !== 'pendiente') {
            return back()->withErrors(['solicitud' => 'Esta solicitud ya fue procesada anteriormente.']);
        }

        DB::transaction(function () use ($solicitud, $user) {
            $nombreLower = mb_strtolower(trim($solicitud->sol_nombre), 'UTF-8');

            if ($solicitud->sol_tipo === 'comunidad') {
                $existe = Comunidad::whereRaw('LOWER(TRIM(com_nombre)) = ?', [$nombreLower])->first();
                if (!$existe) {
                    Comunidad::create([
                        'com_nombre'         => trim($solicitud->sol_nombre),
                        'com_ubicacion'      => trim($solicitud->sol_ubicacion ?: 'Sin ubicación registrada'),
                        'com_id_tor'         => $solicitud->sol_id_tor,
                        'com_status'         => true,
                        'com_id_usu_created' => $user->usu_id,
                    ]);
                }
            } else {
                $existe = CatalogoCargoComunitario::whereRaw('LOWER(TRIM(ccc_nombre)) = ?', [$nombreLower])->first();
                if (!$existe) {
                    CatalogoCargoComunitario::create([
                        'ccc_nombre'         => trim($solicitud->sol_nombre),
                        'ccc_status'         => true,
                        'ccc_id_usu_created' => $user->usu_id,
                    ]);
                }
            }

            $solicitud->update([
                'sol_estado'         => 'aprobada',
                'sol_id_usu_revisor' => $user->usu_id,
            ]);

            $tnoId = TipoNotificacion::first()?->tno_id ?? 1;
            $etiqueta = $solicitud->sol_tipo === 'comunidad' ? 'comunidad' : 'cargo comunitario';
            Notificacion::create([
                'not_id_usu'           => $solicitud->sol_id_usu_solicitante,
                'not_id_tno'           => $tnoId,
                'not_id_equ'           => $solicitud->sol_id_equ,
                'not_mensaje'          => "Tu solicitud de {$etiqueta} \"{$solicitud->sol_nombre}\" fue APROBADA y ya está disponible en el catálogo.",
                'not_leida'            => false,
                'not_fecha_generacion' => now(),
            ]);
        });

        return back()->with('success', "Solicitud aprobada y registro \"{$solicitud->sol_nombre}\" creado en el catálogo.");
    }

    /**
     * Profesor o Coordinador rechaza la solicitud.
     */
    public function rechazar(Request $request, int $id)
    {
        $user = auth()->user();
        abort_unless($user && ($user->esCoordinador() || $user->esProfesor()), 403);

        $solicitud = SolicitudCatalogo::findOrFail($id);
        if ($solicitud->sol_estado !== 'pendiente') {
            return back()->withErrors(['solicitud' => 'Esta solicitud ya fue procesada anteriormente.']);
        }

        $obs = trim((string) ($request->sol_observacion_revision ?? ''));

        $solicitud->update([
            'sol_estado'               => 'rechazada',
            'sol_observacion_revision' => $obs ?: 'Solicitud rechazada por el docente/coordinador.',
            'sol_id_usu_revisor'       => $user->usu_id,
        ]);

        $tnoId = TipoNotificacion::first()?->tno_id ?? 1;
        $etiqueta = $solicitud->sol_tipo === 'comunidad' ? 'comunidad' : 'cargo comunitario';
        Notificacion::create([
            'not_id_usu'           => $solicitud->sol_id_usu_solicitante,
            'not_id_tno'           => $tnoId,
            'not_id_equ'           => $solicitud->sol_id_equ,
            'not_mensaje'          => "Tu solicitud de {$etiqueta} \"{$solicitud->sol_nombre}\" fue RECHAZADA." . ($obs ? " Motivo: {$obs}" : ''),
            'not_leida'            => false,
            'not_fecha_generacion' => now(),
        ]);

        return back()->with('success', "Solicitud \"{$solicitud->sol_nombre}\" rechazada.");
    }
}
