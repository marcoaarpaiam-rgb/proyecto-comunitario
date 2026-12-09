<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use App\Services\EvaluacionTrayectoService;
use App\Services\InstrumentosPstService;
use App\Models\Equipo;
use App\Models\Seccion;

class DemoProduccionPstSeeder extends Seeder
{
    private array $usuarioCache = [];

    public function run(): void
    {
        // Asegurar catálogos base si faltaran
        if (DB::table('trayecto')->count() === 0) {
            $this->call(TrayectoSeeder::class);
        }
        if (DB::table('turno')->count() === 0) {
            $this->call(TurnoSeeder::class);
        }
        $this->call(ComunidadSeeder::class);
        $this->call(PeriodoAcademicoActivoSeeder::class);
        if (DB::table('esquemas_evaluacion')->count() === 0) {
            $this->call(EsquemasEvaluacionSeeder::class);
        }
        if (DB::table('rubricas')->count() === 0) {
            $this->call(RubricaPnfSeeder::class);
        }
        if (DB::table('catalogo_entregables_pnfi')->count() === 0) {
            $this->call(CatalogoEntregablesPnfiSeeder::class);
        }

        $evalSvc = app(EvaluacionTrayectoService::class);
        $instSvc = app(InstrumentosPstService::class);

        DB::transaction(function () use ($evalSvc, $instSvc) {
            $now = now();
            $passDefault = Hash::make('password123');

            $rolCoordId = DB::table('rol')->where('rol_nombre', 'coordinador')->value('rol_id') ?? 1;
            $rolProfId  = DB::table('rol')->where('rol_nombre', 'profesor_proyecto')->value('rol_id') ?? 2;
            $rolLiderId = DB::table('rol')->where('rol_nombre', 'lider')->value('rol_id') ?? 3;

            $coordId = DB::table('usuario')->where('usu_username', 'coordinador')->value('usu_id') ?? 1;
            $profPrincipalId = DB::table('usuario')->where('usu_username', 'profesor')->value('usu_id') ?? 2;
            $liderPrincipalId = DB::table('usuario')->where('usu_username', 'lider')->value('usu_id') ?? 3;

            // Asegurar otro profesor demo para pruebas multi-profesor
            $profSecId = $this->upsertUsuario([
                'usu_cedula'                => '15000002',
                'usu_primer_nombre'         => 'Elena',
                'usu_primer_apellido'       => 'Rivas',
                'usu_email'                 => 'elena.rivas@uptp.edu.ve',
                'usu_telefono'              => '04145550102',
                'usu_formacion_profesional' => 'Ingeniera en Informática / MSc. Telemática',
                'usu_tiene_acceso'          => true,
                'usu_username'              => '15000002',
                'usu_password'              => $passDefault,
                'usu_status'                => true,
            ], $rolProfId);

            // ── 1. SECCIONES (4 TRAYECTOS × 8 SEMESTRES, 3 TURNOS) ───────────────────────
            $turnos = DB::table('turno')->pluck('tur_id', 'tur_nombre');
            $turManana = $turnos['Mañana'] ?? 1;
            $turTarde  = $turnos['Tarde'] ?? 2;
            $turNoche  = $turnos['Noche'] ?? 3;

            $definicionSecciones = [
                ['codigo' => '111', 'tra' => 1, 'sem' => 1, 'tur' => $turManana, 'prof' => $profSecId],
                ['codigo' => '221', 'tra' => 1, 'sem' => 2, 'tur' => $turManana, 'prof' => $profPrincipalId],
                ['codigo' => '331', 'tra' => 2, 'sem' => 3, 'tur' => $turTarde,  'prof' => $profSecId],
                ['codigo' => '441', 'tra' => 2, 'sem' => 4, 'tur' => $turTarde,  'prof' => $profPrincipalId],
                ['codigo' => '551', 'tra' => 3, 'sem' => 5, 'tur' => $turManana, 'prof' => $profSecId],
                ['codigo' => '661', 'tra' => 3, 'sem' => 6, 'tur' => $turNoche,  'prof' => $profPrincipalId],
                ['codigo' => '771', 'tra' => 4, 'sem' => 7, 'tur' => $turTarde,  'prof' => $profSecId],
                ['codigo' => '881', 'tra' => 4, 'sem' => 8, 'tur' => $turNoche,  'prof' => $profPrincipalId],
            ];

            $seccionesMap = [];
            $esqId = DB::table('esquemas_evaluacion')->where('esq_activo', true)->value('esq_id') ?? 1;

            foreach ($definicionSecciones as $sd) {
                $sec = DB::table('seccion')->where('sec_codigo', $sd['codigo'])->where('sec_status', true)->first();
                if (!$sec) {
                    $secId = DB::table('seccion')->insertGetId([
                        'sec_codigo'         => $sd['codigo'],
                        'sec_id_tra'         => $sd['tra'],
                        'sec_semestre'       => $sd['sem'],
                        'sec_id_tur'         => $sd['tur'],
                        'sec_status'         => true,
                        'sec_created_at'     => $now,
                        'sec_updated_at'     => $now,
                        'sec_id_usu_created' => $coordId,
                    ]);
                } else {
                    $secId = $sec->sec_id;
                    DB::table('seccion')->where('sec_id', $secId)->update([
                        'sec_id_tra'   => $sd['tra'],
                        'sec_semestre' => $sd['sem'],
                        'sec_id_tur'   => $sd['tur'],
                        'sec_updated_at' => $now,
                    ]);
                }
                $seccionesMap[$sd['codigo']] = $secId;

                // Asignar profesor activo si no tiene o asegurar profPrincipal en secciones modelo
                $tieneProf = DB::table('profesor_seccion')
                    ->where('pse_id_sec', $secId)
                    ->where('pse_status', true)
                    ->exists();

                if (!$tieneProf) {
                    DB::table('profesor_seccion')->insert([
                        'pse_id_sec'           => $secId,
                        'pse_id_usu'           => $sd['prof'],
                        'pse_fecha_asignacion' => $now->toDateString(),
                        'pse_status'           => true,
                        'pse_created_at'       => $now,
                        'pse_updated_at'       => $now,
                        'pse_id_usu_created'   => $coordId,
                    ]);
                } elseif (in_array($sd['codigo'], ['221', '441', '661', '881'], true)) {
                    DB::table('profesor_seccion')->where('pse_id_sec', $secId)->update(['pse_status' => false]);
                    DB::table('profesor_seccion')->updateOrInsert(
                        ['pse_id_sec' => $secId, 'pse_id_usu' => $profPrincipalId],
                        [
                            'pse_fecha_asignacion' => $now->toDateString(),
                            'pse_status'           => true,
                            'pse_updated_at'       => $now,
                            'pse_created_at'       => $now,
                            'pse_id_usu_created'   => $coordId,
                        ]
                    );
                }

                // Vincular esquema de evaluación activo a la sección
                DB::table('esquema_seccion')->updateOrInsert(
                    ['esq_sec_id_sec' => $secId, 'esq_sec_id_esq' => $esqId],
                    ['esq_sec_lapso' => '2026-II', 'esq_sec_activo' => 1, 'created_at' => $now, 'updated_at' => $now]
                );
            }

            // ── 2. COMUNIDADES, RESPONSABLES Y CATÁLOGO CERRADO DE CARGOS ─────────────────
            $torComunal = DB::table('tipo_organizacion')->value('tor_id') ?? 1;
            $comunidadesNombres = [
                'Consejo Comunal El Samán'               => ['ubic' => 'Sector El Samán, Acarigua', 'resp_ci' => '18111001', 'resp_nom' => 'Carmen', 'resp_ape' => 'Salazar', 'cargo' => 'Vocero Principal'],
                'Escuela Técnica Industrial Acarigua'    => ['ubic' => 'Av. Los Pioneros, Acarigua', 'resp_ci' => '18111002', 'resp_nom' => 'Miguel', 'resp_ape' => 'Cordero', 'cargo' => 'Director(a) / Coordinador(a) de Institución'],
                'Ambulatorio Urbano Tipo I Durigua'      => ['ubic' => 'Urb. Durigua Centro, Acarigua', 'resp_ci' => '18111003', 'resp_nom' => 'Rosa', 'resp_ape' => 'Mendoza', 'cargo' => 'Coordinador(a) de Proyectos'],
                'Unidad Educativa Nacional Araure'       => ['ubic' => 'Calle 5 con Av. 24, Araure', 'resp_ci' => '18111004', 'resp_nom' => 'Héctor', 'resp_ape' => 'Brito', 'cargo' => 'Subdirector Académico'],
                'Casa Comunal Villa Araure'              => ['ubic' => 'Sector Villa Araure II, Araure', 'resp_ci' => '18111005', 'resp_nom' => 'Yolanda', 'resp_ape' => 'Peña', 'cargo' => 'Jefe(a) de Comunidad'],
                'Cooperativa Agrícola Portuguesa Sur'    => ['ubic' => 'Zona Industrial II, Acarigua', 'resp_ci' => '18111006', 'resp_nom' => 'Ernesto', 'resp_ape' => 'Quintero', 'cargo' => 'Representante Legal'],
            ];

            $comunidadesIds = [];
            foreach ($comunidadesNombres as $cNom => $info) {
                $com = DB::table('comunidad')->where('com_nombre', $cNom)->first();
                if (!$com) {
                    $comId = DB::table('comunidad')->insertGetId([
                        'com_nombre'         => $cNom,
                        'com_ubicacion'      => $info['ubic'],
                        'com_id_tor'         => $torComunal,
                        'com_status'         => true,
                        'com_created_at'     => $now,
                        'com_updated_at'     => $now,
                        'com_id_usu_created' => $coordId,
                    ]);
                } else {
                    $comId = $com->com_id;
                }
                $comunidadesIds[$cNom] = $comId;

                // Asegurar cargo en catálogo cerrado
                DB::table('catalogo_cargo_comunitario')->updateOrInsert(
                    ['ccc_nombre' => $info['cargo']],
                    ['ccc_status' => true, 'ccc_id_usu_created' => $coordId]
                );

                // Responsable comunitario con cédula y RIF
                $respUsuId = $this->upsertUsuario([
                    'usu_cedula'          => $info['resp_ci'],
                    'usu_rif'             => 'V-' . $info['resp_ci'] . '-1',
                    'usu_primer_nombre'   => $info['resp_nom'],
                    'usu_primer_apellido' => $info['resp_ape'],
                    'usu_email'           => strtolower($info['resp_nom'] . '.' . $info['resp_ci'] . '@comunidad.ve'),
                    'usu_telefono'        => '0416777' . substr($info['resp_ci'], -4),
                    'usu_tiene_acceso'    => false,
                    'usu_status'          => true,
                ]);

                DB::table('persona_cargo')->updateOrInsert(
                    ['pca_id_usu' => $respUsuId, 'pca_cargo' => $info['cargo']],
                    ['pca_fecha_inicio' => $now->toDateString(), 'pca_status' => true, 'pca_created_at' => $now, 'pca_id_usu_created' => $coordId]
                );

                DB::table('responsable_comunidad')->updateOrInsert(
                    ['rco_id_com' => $comId, 'rco_id_usu' => $respUsuId],
                    ['rco_fecha_inicio' => $now->toDateString(), 'rco_status' => true, 'rco_created_at' => $now, 'rco_id_usu_created' => $coordId]
                );
            }

            // ── 3. POBLAR >= 30 ESTUDIANTES POR SECCIÓN Y ARMAR EQUIPOS DE 3-5 ────────────
            $nombresPool = ['José', 'María', 'Luis', 'Ana', 'Carlos', 'Sofía', 'Diego', 'Valentina', 'Andrés', 'Camila', 'Gabriel', 'Lucía', 'Daniel', 'Paula', 'Javier', 'Elena'];
            $apellidosPool = ['Pérez', 'Gómez', 'Rodríguez', 'Martínez', 'López', 'García', 'Hernández', 'Sánchez', 'Ramírez', 'Torres', 'Flores', 'Rivera', 'Rojas', 'Díaz', 'Medina', 'Castro'];

            $todasSeccionesActivas = DB::table('seccion')->where('sec_status', true)->get();
            $estudiantesPorSeccion = [];
            $cedSeq = 26000100;

            foreach ($todasSeccionesActivas as $secObj) {
                $secId = $secObj->sec_id;
                $existentes = DB::table('estudiante_seccion as es')
                    ->join('usuario as u', 'u.usu_id', '=', 'es.ese_id_usu')
                    ->where('es.ese_id_sec', $secId)
                    ->where('es.ese_status', true)
                    ->where('u.usu_status', true)
                    ->pluck('u.usu_id')
                    ->toArray();

                $faltan = max(0, 32 - count($existentes));
                for ($i = 0; $i < $faltan; $i++) {
                    $cedSeq++;
                    $ci = (string) $cedSeq;
                    $nom = $nombresPool[($cedSeq + $i) % count($nombresPool)];
                    $ape = $apellidosPool[($cedSeq * 3 + $i) % count($apellidosPool)];
                    $uid = $this->upsertUsuario([
                        'usu_cedula'           => $ci,
                        'usu_primer_nombre'    => $nom,
                        'usu_primer_apellido'  => $ape,
                        'usu_email'            => strtolower("est{$ci}@uptp.edu.ve"),
                        'usu_telefono'         => '0412' . substr($ci, -7),
                        'usu_tiene_acceso'     => false,
                        'usu_username'         => $ci,
                        'usu_password'         => Hash::make($ci),
                        'usu_status'           => true,
                        'usu_estado_academico' => 'regular',
                    ], null);

                    DB::table('estudiante_seccion')->updateOrInsert(
                        ['ese_id_usu' => $uid, 'ese_id_sec' => $secId],
                        ['ese_fecha_asignacion' => $now->toDateString(), 'ese_status' => true, 'ese_created_at' => $now, 'ese_updated_at' => $now, 'ese_id_usu_created' => $coordId]
                    );
                    $existentes[] = $uid;
                }
                $estudiantesPorSeccion[$secId] = array_values(array_unique($existentes));
            }

            // ── 4. CREAR EQUIPOS DE RELLENO (3 A 5 INTEGRANTES) + EQUIPOS MODELO ──────────
            $modNuevo = DB::table('modalidad_proyecto')->where('mpr_nombre', 'Nuevo')->value('mpr_id') ?? 1;
            $modCont  = DB::table('modalidad_proyecto')->where('mpr_nombre', 'Continuación')->value('mpr_id') ?? 2;
            $modReing = DB::table('modalidad_proyecto')->where('mpr_nombre', 'Reingeniería')->value('mpr_id') ?? 3;
            $modRApl  = DB::table('modalidad_proyecto')->where('mpr_nombre', 'like', '%Aplazado%')->value('mpr_id') ?? 4;
            $modRNPre = DB::table('modalidad_proyecto')->where('mpr_nombre', 'like', '%No Presentado%')->value('mpr_id') ?? 5;

            $tprAlfa  = DB::table('tipo_proyecto')->where('tpr_nombre', 'like', '%Alfabet%')->value('tpr_id') ?? 5;
            $tprSoft  = DB::table('tipo_proyecto')->where('tpr_nombre', 'like', '%Software%')->value('tpr_id') ?? 6;
            $tprAdmin = DB::table('tipo_proyecto')->where('tpr_nombre', 'like', '%Administrativo%')->value('tpr_id') ?? 4;

            $comList = array_values($comunidadesIds);

            // Equipos base en todas las secciones para agrupar a los >=30 estudiantes en equipos de 4 estudiantes
            foreach ($definicionSecciones as $sIdx => $sd) {
                $secId = $seccionesMap[$sd['codigo']];
                $pool = $estudiantesPorSeccion[$secId];
                // Filtrar estudiantes aún sin equipo activo
                $disponibles = array_values(array_filter($pool, function ($uid) {
                    return !DB::table('equipo_integrante')->where('ein_id_usu', $uid)->where('ein_status', true)->exists();
                }));

                // Reservamos primeros grupos para equipos modelo en 221, 441, 661, 881; el resto en equipos normales de 4
                $secObj = Seccion::with('trayecto.pnf')->find($secId);
                $prefijoSec = $secObj ? Equipo::prefijoOficialSeccion($secObj)['prefix'] : "PNFI-ACA11-{$sd['codigo']}";
                $chunks = array_chunk($disponibles, 4);
                $totalPlanSec = max(1, count($chunks));
                foreach ($chunks as $cIdx => $grupo) {
                    if (count($grupo) < 3) continue; // mínimo 3 por equipo
                    $tituloGrupo = "Solución Tecnológica {$sd['codigo']} Grupo " . ($cIdx + 1);
                    $equCod = "{$prefijoSec}-" . ($cIdx + 1) . "/{$totalPlanSec}";
                    $legacyCod = "PROD-{$sd['codigo']}-E" . ($cIdx + 1);
                    if (
                        DB::table('equipo')->where('equ_id_sec', $secId)->where('equ_titulo', $tituloGrupo)->exists()
                        || DB::table('equipo')->where('equ_codigo', $equCod)->exists()
                        || DB::table('equipo')->where('equ_codigo', $legacyCod)->exists()
                    ) {
                        continue;
                    }

                    // Los primeros equipos de 221, 441, 661, 881 los reservamos para casos especiales abajo (si no existen)
                    if (in_array($sd['codigo'], ['221', '441', '661', '881'], true) && $cIdx < 3) {
                        continue;
                    }

                    $comId = $comList[($sIdx + $cIdx) % count($comList)];
                    $this->crearEquipoCompleto([
                        'codigo'       => $equCod,
                        'titulo'       => "Solución Tecnológica {$sd['codigo']} Grupo " . ($cIdx + 1),
                        'sec_id'       => $secId,
                        'tra_id'       => $sd['tra'],
                        'integrantes'  => $grupo,
                        'com_id'       => $comId,
                        'tpr_id'       => $sd['tra'] === 1 ? $tprAlfa : $tprSoft,
                        'mpr_id'       => $modNuevo,
                        'aprobado'     => true,
                        'prof_id'      => $sd['prof'],
                        'coord_id'     => $coordId,
                        'rol_lider_id' => $rolLiderId,
                    ]);
                }
            }

            // Helper para obtener N estudiantes libres de una sección (crea si no hay suficientes)
            $tomarEstudiantes = function (string $secCod, int $cant) use (&$seccionesMap, &$cedSeq, $passDefault, $coordId): array {
                $secId = $seccionesMap[$secCod];
                $libres = DB::table('estudiante_seccion as es')
                    ->join('usuario as u', 'u.usu_id', '=', 'es.ese_id_usu')
                    ->where('es.ese_id_sec', $secId)
                    ->where('es.ese_status', true)
                    ->where('u.usu_status', true)
                    ->whereNotExists(function ($q) {
                        $q->select(DB::raw(1))->from('equipo_integrante as ei')
                            ->whereColumn('ei.ein_id_usu', 'u.usu_id')->where('ei.ein_status', true);
                    })
                    ->pluck('u.usu_id')
                    ->take($cant)
                    ->toArray();

                while (count($libres) < $cant) {
                    $cedSeq++;
                    $ci = (string) $cedSeq;
                    $uid = $this->upsertUsuario([
                        'usu_cedula'          => $ci,
                        'usu_primer_nombre'   => 'Est',
                        'usu_primer_apellido' => 'Demo' . substr($ci, -3),
                        'usu_email'           => "demo{$ci}@uptp.edu.ve",
                        'usu_telefono'        => '0412' . substr($ci, -7),
                        'usu_tiene_acceso'    => false,
                        'usu_username'        => $ci,
                        'usu_password'        => Hash::make($ci),
                        'usu_status'          => true,
                    ], null);
                    DB::table('estudiante_seccion')->updateOrInsert(
                        ['ese_id_usu' => $uid, 'ese_id_sec' => $secId],
                        ['ese_fecha_asignacion' => now()->toDateString(), 'ese_status' => true, 'ese_created_at' => now(), 'ese_updated_at' => now(), 'ese_id_usu_created' => $coordId]
                    );
                    $libres[] = $uid;
                }
                return $libres;
            };

            // ── 5. ESCENARIOS MODELO COMPLETOS (T1, T2, T3, T4) ───────────────────────────

            // A) TRAYECTO I: DEMO-T1-ALFA (Nuevo + Alerta Alfabetización compartida + 4 Actores PST I + Acta Final Cerrada Aprobada)
            $resT1Alfa = $this->asegurarEquipoEscenario(
                'DEMO-T1-ALFA',
                'Plan de Alfabetización Tecnológica en Software Libre — El Samán',
                $seccionesMap['221'],
                1,
                $tomarEstudiantes('221', 4),
                $comunidadesIds['Consejo Comunal El Samán'],
                $tprAlfa,
                $modNuevo,
                ['coord_id' => $coordId, 'prof_id' => $profPrincipalId, 'rol_lider_id' => $rolLiderId, 'lider_ced' => '27000101']
            );
            $this->poblarPuntosYEntregables($resT1Alfa['equ_id'], $resT1Alfa['pco_id'], $resT1Alfa['integrantes'], 1, $profPrincipalId, true);
            $this->poblarPreSocYFinal($resT1Alfa['equ_id'], $resT1Alfa['pco_id'], 1, $resT1Alfa['integrantes'], $profPrincipalId, 'aprobado');
            $this->evaluar4ActoresOficiales($evalSvc, $instSvc, $resT1Alfa['pco_id'], $resT1Alfa['equ_id'], 1, $resT1Alfa['integrantes'], $profPrincipalId, 'aprobado');

            // B) TRAYECTO I: DEMO-T1-ACTIVO (Nuevo misma comunidad para alerta + Snapshot Cambio de Líder + 1 Retirado + Tutor Externo + Solicitud Pendiente)
            $resT1Activo = $this->asegurarEquipoEscenario(
                'DEMO-T1-ACTIVO',
                'Soporte Técnico y Capacitación Comunitaria — El Samán II',
                $seccionesMap['221'],
                1,
                $tomarEstudiantes('221', 5),
                $comunidadesIds['Consejo Comunal El Samán'],
                $tprAlfa,
                $modNuevo,
                ['coord_id' => $coordId, 'prof_id' => $profPrincipalId, 'rol_lider_id' => $rolLiderId, 'lider_ced' => '27000102']
            );
            // Tutor Externo
            $tutorExtId = $this->upsertUsuario([
                'usu_cedula'                => '13555888',
                'usu_primer_nombre'         => 'Ing. Marcos',
                'usu_primer_apellido'       => 'Silva',
                'usu_email'                 => 'msilva.externo@cantv.com.ve',
                'usu_telefono'              => '04145559988',
                'usu_formacion_profesional' => 'Ingeniero de Sistemas — Especialista Linux',
                'usu_es_tutor_externo'      => true,
                'usu_tiene_acceso'          => false,
                'usu_status'                => true,
            ]);
            DB::table('tutor')->updateOrInsert(
                ['tut_id_equ' => $resT1Activo['equ_id']],
                [
                    'tut_id_usu'                 => $tutorExtId,
                    'tut_es_externo'             => true,
                    'tut_formacion_especialidad' => 'Ingeniero de Sistemas — Especialista Linux',
                    'tut_status'                 => true,
                    'tut_created_at'             => $now,
                    'tut_updated_at'             => $now,
                    'tut_id_usu_created'         => $profPrincipalId,
                ]
            );
            // Cambio de líder con snapshot + 1 integrante retirado
            $this->aplicarSnapshotCambioLiderYRetiro($resT1Activo['equ_id'], $resT1Activo['integrantes'], $profPrincipalId, $rolLiderId);
            $this->poblarPuntosYEntregables($resT1Activo['equ_id'], $resT1Activo['pco_id'], array_slice($resT1Activo['integrantes'], 0, 4), 1, $profPrincipalId, false);

            // C) TRAYECTO II: DEMO-T2-SELECTIVO (Modalidad Continuación + Pre-socialización selectiva individual + Enlace Jurado 12h + PIN 442026)
            $resT2Sel = $this->asegurarEquipoEscenario(
                'DEMO-T2-SELECTIVO',
                'Sistema Web de Control de Inventario y Asistencia — E.T.I. Acarigua',
                $seccionesMap['441'],
                2,
                $tomarEstudiantes('441', 5),
                $comunidadesIds['Escuela Técnica Industrial Acarigua'],
                $tprSoft,
                $modCont,
                ['coord_id' => $coordId, 'prof_id' => $profPrincipalId, 'rol_lider_id' => $rolLiderId, 'lider_ced' => '27000201', 'pco_previo' => $resT1Alfa['pco_id']]
            );
            $this->poblarPuntosYEntregables($resT2Sel['equ_id'], $resT2Sel['pco_id'], $resT2Sel['integrantes'], 2, $profPrincipalId, true);
            $this->poblarPreSocYFinal($resT2Sel['equ_id'], $resT2Sel['pco_id'], 2, $resT2Sel['integrantes'], $profPrincipalId, 'selectiva', '442026', 'demo_jurado_token_pst2_activo_48chars_000001');

            // D) TRAYECTO II: DEMO-T2-CERRADO (Modalidad Reingeniería + 4 Actores PST II + Acta Final Cerrada Aprobada Inmutable)
            $resT2Cer = $this->asegurarEquipoEscenario(
                'DEMO-T2-CERRADO',
                'Reingeniería del Módulo de Historias Médicas — Ambulatorio Durigua',
                $seccionesMap['441'],
                2,
                $tomarEstudiantes('441', 4),
                $comunidadesIds['Ambulatorio Urbano Tipo I Durigua'],
                $tprSoft,
                $modReing,
                [
                    'coord_id'      => $coordId,
                    'prof_id'       => $profPrincipalId,
                    'rol_lider_id'  => $rolLiderId,
                    'lider_ced'     => '27000202',
                    'pco_previo'    => $resT1Alfa['pco_id'],
                    'justificacion' => 'Reingeniería total de base de datos heredada y migración a arquitectura web Laravel + Vue 3 en Software Libre.',
                ]
            );
            $this->poblarPuntosYEntregables($resT2Cer['equ_id'], $resT2Cer['pco_id'], $resT2Cer['integrantes'], 2, $profPrincipalId, true);
            $this->poblarPreSocYFinal($resT2Cer['equ_id'], $resT2Cer['pco_id'], 2, $resT2Cer['integrantes'], $profPrincipalId, 'aprobado');
            $this->evaluar4ActoresOficiales($evalSvc, $instSvc, $resT2Cer['pco_id'], $resT2Cer['equ_id'], 2, $resT2Cer['integrantes'], $profPrincipalId, 'aprobado');

            // E) TRAYECTO III: DEMO-T3-APLAZADO (Reactivación de Aplazado + 4 Actores PST III <16 pts + Acta Cerrada Aplazada + Integrantes Bloqueados)
            $resT3Apl = $this->asegurarEquipoEscenario(
                'DEMO-T3-APLAZADO',
                'Sistema de Gestión de Rutas y Despacho — Cooperativa Portuguesa Sur',
                $seccionesMap['661'],
                3,
                $tomarEstudiantes('661', 4),
                $comunidadesIds['Cooperativa Agrícola Portuguesa Sur'],
                $tprAdmin,
                $modRApl,
                ['coord_id' => $coordId, 'prof_id' => $profPrincipalId, 'rol_lider_id' => $rolLiderId, 'lider_ced' => '27000301']
            );
            $this->poblarPuntosYEntregables($resT3Apl['equ_id'], $resT3Apl['pco_id'], $resT3Apl['integrantes'], 3, $profPrincipalId, true);
            $this->poblarPreSocYFinal($resT3Apl['equ_id'], $resT3Apl['pco_id'], 3, $resT3Apl['integrantes'], $profPrincipalId, 'aplazado');
            $this->evaluar4ActoresOficiales($evalSvc, $instSvc, $resT3Apl['pco_id'], $resT3Apl['equ_id'], 3, $resT3Apl['integrantes'], $profPrincipalId, 'aplazado');

            // F) TRAYECTO III: DEMO-T3-CERO (Equipo cerrado automáticamente por quedar con 0 integrantes activos)
            $resT3Cero = $this->asegurarEquipoEscenario(
                'DEMO-T3-CERO',
                'Plataforma de Seguimiento Comunal — Villa Araure (Cerrado 0 Integrantes)',
                $seccionesMap['661'],
                3,
                $tomarEstudiantes('661', 3),
                $comunidadesIds['Casa Comunal Villa Araure'],
                $tprSoft,
                $modNuevo,
                ['coord_id' => $coordId, 'prof_id' => $profPrincipalId, 'rol_lider_id' => $rolLiderId]
            );
            DB::table('equipo_integrante')->where('ein_id_equ', $resT3Cero['equ_id'])->update([
                'ein_status'      => false,
                'ein_fecha_salida'=> $now->toDateString(),
                'ein_motivo_baja' => 'Retiro voluntario de todos los integrantes del equipo.',
            ]);
            DB::table('equipo')->where('equ_id', $resT3Cero['equ_id'])->update(['equ_status' => false]);
            DB::table('proyecto_comunidad')->where('pco_id', $resT3Cero['pco_id'])->update(['pco_estado_postulacion' => 'cancelado']);
            $estNoPres = DB::table('estado_proyecto')->whereRaw("LOWER(epr_nombre) LIKE '%no presentado%'")->value('epr_id') ?? 3;
            DB::table('resultado_proyecto')->updateOrInsert(
                ['rpr_id_pco' => $resT3Cero['pco_id']],
                [
                    'rpr_id_equ' => $resT3Cero['equ_id'], 'rpr_id_tra' => 3, 'rpr_id_epr' => $estNoPres,
                    'rpr_observaciones' => 'Equipo cerrado automáticamente por quedar con 0 integrantes activos.',
                    'rpr_fecha_registro' => $now->toDateString(), 'rpr_status' => true, 'rpr_created_at' => $now, 'rpr_updated_at' => $now,
                ]
            );
            $teeCierreId = $this->getOrCreateEventoId('Cierre por Sin Integrantes');
            DB::table('historial_equipo')->updateOrInsert(
                ['heq_id_equ' => $resT3Cero['equ_id'], 'heq_id_tee' => $teeCierreId],
                ['heq_motivo' => 'Equipo cerrado automáticamente por 0 integrantes activos.', 'heq_fecha_evento' => $now->toDateString(), 'heq_created_at' => $now, 'heq_id_usu_created' => $profPrincipalId]
            );

            // G) TRAYECTO IV: DEMO-T4-REACT (Reactivación de No Presentado + 4 Actores PST IV evaluados + Enlace Jurado 12h + listo para cierre)
            $resT4React = $this->asegurarEquipoEscenario(
                'DEMO-T4-REACT',
                'Ecosistema Digital de Seguridad Ciudadana y Reportes — Araure',
                $seccionesMap['881'],
                4,
                $tomarEstudiantes('881', 4),
                $comunidadesIds['Unidad Educativa Nacional Araure'],
                $tprSoft,
                $modRNPre,
                ['coord_id' => $coordId, 'prof_id' => $profPrincipalId, 'rol_lider_id' => $rolLiderId, 'lider_ced' => '27000401']
            );
            $this->poblarPuntosYEntregables($resT4React['equ_id'], $resT4React['pco_id'], $resT4React['integrantes'], 4, $profPrincipalId, true);
            $this->poblarPreSocYFinal($resT4React['equ_id'], $resT4React['pco_id'], 4, $resT4React['integrantes'], $profPrincipalId, 'pendiente_acta', '882026', 'demo_jurado_token_pst4_activo_48chars_000002');
            $this->evaluar4ActoresOficiales($evalSvc, $instSvc, $resT4React['pco_id'], $resT4React['equ_id'], 4, $resT4React['integrantes'], $profPrincipalId, 'sin_cerrar');

            // ── 5.5 NORMALIZAR 100% DE CÓDIGOS A NOMENCLATURA OFICIAL PNFI-ACA ───────────
            foreach (Seccion::pluck('sec_id') as $secNormId) {
                Equipo::recalcularCodigosSeccion((int) $secNormId, null, $coordId, true);
            }

            $codT1Alfa = DB::table('equipo')->where('equ_id', $resT1Alfa['equ_id'])->value('equ_codigo');
            $codT1Act  = DB::table('equipo')->where('equ_id', $resT1Activo['equ_id'])->value('equ_codigo');
            $codT2Sel  = DB::table('equipo')->where('equ_id', $resT2Sel['equ_id'])->value('equ_codigo');
            $codT2Cer  = DB::table('equipo')->where('equ_id', $resT2Cer['equ_id'])->value('equ_codigo');
            $codT3Apl  = DB::table('equipo')->where('equ_id', $resT3Apl['equ_id'])->value('equ_codigo');
            $codT3Cero = DB::table('equipo')->where('equ_id', $resT3Cero['equ_id'])->value('equ_codigo');
            $codT4React = DB::table('equipo')->where('equ_id', $resT4React['equ_id'])->value('equ_codigo');

            foreach ([
                [$resT1Alfa['pco_id'], $codT1Alfa, $resT1Alfa['equ_id']],
                [$resT1Activo['pco_id'], $codT1Act, $resT1Activo['equ_id']],
                [$resT2Sel['pco_id'], $codT2Sel, $resT2Sel['equ_id']],
                [$resT2Cer['pco_id'], $codT2Cer, $resT2Cer['equ_id']],
                [$resT3Apl['pco_id'], $codT3Apl, $resT3Apl['equ_id']],
                [$resT3Cero['pco_id'], $codT3Cero, $resT3Cero['equ_id']],
                [$resT4React['pco_id'], $codT4React, $resT4React['equ_id']],
            ] as [$pcoUpdId, $codOficial, $equUpdId]) {
                $titUpd = DB::table('equipo')->where('equ_id', $equUpdId)->value('equ_titulo');
                DB::table('proyecto_comunidad')->where('pco_id', $pcoUpdId)->update([
                    'pco_resumen' => "Proyecto modelo oficial {$codOficial}: {$titUpd}.",
                ]);
            }

            // ── 6. SOLICITUDES DE CATÁLOGO (PENDIENTE, APROBADA, RECHAZADA) ───────────────
            $liderActivoId = DB::table('usuario')->where('usu_cedula', '27000102')->value('usu_id') ?? $liderPrincipalId;
            $solicitudesDemo = [
                [
                    'sol_tipo' => 'comunidad', 'sol_nombre' => 'Centro Cultural Tomás Montilla',
                    'sol_ubicacion' => 'Av. Páez, Acarigua', 'sol_id_tor' => $torComunal,
                    'sol_estado' => 'pendiente', 'sol_observacion_revision' => null,
                    'sol_id_equ' => $resT1Activo['equ_id'], 'sol_id_usu_solicitante' => $liderActivoId, 'sol_id_usu_revisor' => null,
                ],
                [
                    'sol_tipo' => 'cargo', 'sol_nombre' => 'Subdirector Académico',
                    'sol_ubicacion' => null, 'sol_id_tor' => null,
                    'sol_estado' => 'aprobada', 'sol_observacion_revision' => 'Cargo validado e incorporado al catálogo oficial.',
                    'sol_id_equ' => $resT2Sel['equ_id'], 'sol_id_usu_solicitante' => $liderActivoId, 'sol_id_usu_revisor' => $profPrincipalId,
                ],
                [
                    'sol_tipo' => 'comunidad', 'sol_nombre' => 'Comunidad Duplicada Test',
                    'sol_ubicacion' => 'Sector Centro', 'sol_id_tor' => $torComunal,
                    'sol_estado' => 'rechazada', 'sol_observacion_revision' => 'La comunidad ya existe en el catálogo oficial bajo otro nombre.',
                    'sol_id_equ' => $resT1Activo['equ_id'], 'sol_id_usu_solicitante' => $liderActivoId, 'sol_id_usu_revisor' => $coordId,
                ],
            ];
            foreach ($solicitudesDemo as $sol) {
                DB::table('solicitud_catalogo')->updateOrInsert(
                    ['sol_tipo' => $sol['sol_tipo'], 'sol_nombre' => $sol['sol_nombre']],
                    $sol
                );
            }

            // ── 7. NOTIFICACIONES CLICABLES (LEÍDAS Y NO LEÍDAS) ──────────────────────────
            DB::table('notificacion')->where('not_mensaje', 'like', '%DEMO-%')->delete();
            $tnoId = DB::table('tipo_notificacion')->value('tno_id') ?? 1;
            $notifs = [
                [$coordId, "El equipo {$codT2Cer} culminó sus 4 evaluaciones y cerró su Acta Final.", '/coordinador/resultados', 'success', false, $resT2Cer['equ_id']],
                [$coordId, "Equipo {$codT3Cero} cerrado automáticamente por quedar sin integrantes activos.", '/coordinador/equipos', 'warning', true, $resT3Cero['equ_id']],
                [$profPrincipalId, 'Tienes una solicitud de catálogo pendiente de revisión (Centro Cultural Tomás Montilla).', '/profesor/equipos', 'warning', false, $resT1Activo['equ_id']],
                [$profPrincipalId, "Nuevo entregable pendiente de revisión en {$codT1Act}.", '/profesor/entregables', 'info', false, $resT1Activo['equ_id']],
                [$profPrincipalId, "Pre-socialización selectiva registrada en {$codT2Sel} (4 avanzan, 1 bloqueado).", '/profesor/socializaciones', 'info', true, $resT2Sel['equ_id']],
                [$liderPrincipalId, 'Recuerda completar la Autoevaluación estudiantil (10%) y revisar tus entregables.', '/lider/autoevaluacion', 'info', false, null],
                [DB::table('usuario')->where('usu_cedula', '27000102')->value('usu_id') ?? $liderActivoId, 'Se aprobó tu solicitud de cargo y hay puntos de control por atender.', '/lider/equipo', 'success', false, $resT1Activo['equ_id']],
                [DB::table('usuario')->where('usu_cedula', '27000201')->value('usu_id') ?? $liderActivoId, "Socialización Final programada para {$codT2Sel}. Descarga las planillas oficiales.", '/lider/autoevaluacion', 'info', false, $resT2Sel['equ_id']],
            ];
            foreach ($notifs as [$uid, $msg, $url, $tipo, $leida, $equId]) {
                DB::table('notificacion')->updateOrInsert(
                    ['not_id_usu' => $uid, 'not_mensaje' => $msg],
                    [
                        'not_url'              => $url,
                        'not_tipo'             => $tipo,
                        'not_leida'            => $leida,
                        'not_fecha_generacion' => $now,
                        'not_fecha_lectura'    => $leida ? $now : null,
                        'not_id_tno'           => $tnoId,
                        'not_id_equ'           => $equId,
                    ]
                );
            }
        });
    }

    private function upsertUsuario(array $attrs, ?int $rolId = null): int
    {
        $ci = $attrs['usu_cedula'];
        if (isset($this->usuarioCache[$ci])) {
            return $this->usuarioCache[$ci];
        }

        $existe = DB::table('usuario')->where('usu_cedula', $ci)->first();
        if ($existe) {
            $id = $existe->usu_id;
            $upd = $attrs;
            unset($upd['usu_password']); // preservar password previa si ya existía
            $upd['usu_updated_at'] = now();
            DB::table('usuario')->where('usu_id', $id)->update($upd);
        } else {
            $attrs['usu_created_at'] = now();
            $attrs['usu_updated_at'] = now();
            $id = DB::table('usuario')->insertGetId($attrs);
        }

        if ($rolId) {
            DB::table('usuario_rol')->updateOrInsert(
                ['uro_id_usu' => $id, 'uro_id_rol' => $rolId],
                ['uro_fecha_inicio' => now()->toDateString(), 'uro_status' => true, 'uro_created_at' => now()]
            );
        }

        $this->usuarioCache[$ci] = $id;
        return $id;
    }

    private function crearEquipoCompleto(array $cfg): array
    {
        $now = now();
        $equId = DB::table('equipo')->insertGetId([
            'equ_codigo'         => $cfg['codigo'],
            'equ_titulo'         => $cfg['titulo'],
            'equ_status'         => true,
            'equ_id_sec'         => $cfg['sec_id'],
            'equ_id_tra'         => $cfg['tra_id'],
            'equ_created_at'     => $now,
            'equ_updated_at'     => $now,
            'equ_id_usu_created' => $cfg['prof_id'],
        ]);

        foreach ($cfg['integrantes'] as $idx => $uid) {
            $esLider = ($idx === 0);
            DB::table('equipo_integrante')->updateOrInsert(
                ['ein_id_equ' => $equId, 'ein_id_usu' => $uid],
                ['ein_es_lider' => $esLider, 'ein_fecha_ingreso' => $now->toDateString(), 'ein_status' => true, 'ein_created_at' => $now, 'ein_updated_at' => $now, 'ein_id_usu_created' => $cfg['prof_id']]
            );
            if ($esLider) {
                $cedActual = DB::table('usuario')->where('usu_id', $uid)->value('usu_cedula');
                DB::table('usuario')->where('usu_id', $uid)->update([
                    'usu_tiene_acceso' => true,
                    'usu_username'     => $cedActual,
                    'usu_password'     => Hash::make($cedActual),
                ]);
                DB::table('usuario_rol')->updateOrInsert(
                    ['uro_id_usu' => $uid, 'uro_id_rol' => $cfg['rol_lider_id']],
                    ['uro_fecha_inicio' => $now->toDateString(), 'uro_status' => true, 'uro_created_at' => $now]
                );
            }
        }

        $pcoId = DB::table('proyecto_comunidad')->insertGetId([
            'pco_id_equ'                    => $equId,
            'pco_id_com'                    => $cfg['com_id'],
            'pco_id_tpr'                    => $cfg['tpr_id'],
            'pco_id_mpr'                    => $cfg['mpr_id'],
            'pco_resumen'                   => "Desarrollo sociotecnológico integral para {$cfg['titulo']}.",
            'pco_linea_investigacion'       => 'Desarrollo de Software y Sistemas de Información',
            'pco_proceso_investigacion'     => 'Investigación Acción Participativa Transformadora (IAPT)',
            'pco_tipo_investigacion'        => 'Proyecto Sociotecnológico',
            'pco_enfoque_investigacion'     => 'Cualitativo',
            'pco_metodologia_investigacion' => 'MERINDE / Marco Lógico',
            'pco_area_comunidad'            => 'Gestión Comunitaria y Tecnológica',
            'pco_localidad'                 => 'Acarigua - Araure, Edo. Portuguesa',
            'pco_fecha_limite'              => $now->copy()->addMonths(4)->toDateString(),
            'pco_fecha_aprobacion'          => $now->toDateString(),
            'pco_comunidad_aprobada'        => true,
            'pco_estado_postulacion'        => 'aprobada',
            'pco_status'                    => true,
            'pco_created_at'                => $now,
            'pco_updated_at'                => $now,
            'pco_id_usu_aprobado'           => $cfg['prof_id'],
            'pco_id_usu_created'            => $cfg['prof_id'],
        ]);

        return ['equ_id' => $equId, 'pco_id' => $pcoId, 'integrantes' => $cfg['integrantes']];
    }

    private function asegurarEquipoEscenario(string $legacyCodigo, string $titulo, int $secId, int $traId, array $integrantes, int $comId, int $tprId, int $mprId, array $extra): array
    {
        $now = now();
        $eq = DB::table('equipo')->where('equ_id_sec', $secId)->where('equ_titulo', $titulo)->first()
            ?? DB::table('equipo')->where('equ_codigo', $legacyCodigo)->first();
        if (!$eq) {
            $secObj = Seccion::with('trayecto.pnf')->find($secId);
            $prefijoSec = $secObj ? Equipo::prefijoOficialSeccion($secObj)['prefix'] : "PNFI-ACA{$traId}1-000";
            $nxt = DB::table('equipo')->where('equ_id_sec', $secId)->count() + 1;
            $codigoInicial = "{$prefijoSec}-{$nxt}/{$nxt}";
            while (DB::table('equipo')->where('equ_codigo', $codigoInicial)->exists()) {
                $nxt++;
                $codigoInicial = "{$prefijoSec}-{$nxt}/{$nxt}";
            }
            $equId = DB::table('equipo')->insertGetId([
                'equ_codigo'         => $codigoInicial,
                'equ_titulo'         => $titulo,
                'equ_status'         => true,
                'equ_id_sec'         => $secId,
                'equ_id_tra'         => $traId,
                'equ_created_at'     => $now,
                'equ_updated_at'     => $now,
                'equ_id_usu_created' => $extra['prof_id'],
            ]);
        } else {
            $equId = $eq->equ_id;
            $integrantesExist = DB::table('equipo_integrante')->where('ein_id_equ', $equId)->pluck('ein_id_usu')->toArray();
            if (!empty($integrantesExist)) {
                $integrantes = $integrantesExist;
            }
        }

        // Si se especificó una cédula memorable para el líder de escenario, asignarla al integrante[0]
        if (!empty($extra['lider_ced']) && isset($integrantes[0])) {
            $cedLider = $extra['lider_ced'];
            $yaOtro = DB::table('usuario')->where('usu_cedula', $cedLider)->where('usu_id', '!=', $integrantes[0])->first();
            if ($yaOtro) {
                $integrantes[0] = $yaOtro->usu_id;
            } else {
                DB::table('usuario')->where('usu_id', $integrantes[0])->update([
                    'usu_cedula'   => $cedLider,
                    'usu_username' => $cedLider,
                    'usu_email'    => "lider.{$cedLider}@uptp.edu.ve",
                    'usu_password' => Hash::make($cedLider),
                ]);
            }
        }

        foreach ($integrantes as $idx => $uid) {
            $esLider = ($idx === 0);
            if (!DB::table('equipo_integrante')->where('ein_id_equ', $equId)->where('ein_id_usu', $uid)->exists()) {
                DB::table('equipo_integrante')->insert([
                    'ein_id_equ' => $equId, 'ein_id_usu' => $uid, 'ein_es_lider' => $esLider,
                    'ein_fecha_ingreso' => $now->toDateString(), 'ein_status' => true,
                    'ein_created_at' => $now, 'ein_updated_at' => $now, 'ein_id_usu_created' => $extra['prof_id'],
                ]);
            }
            if ($esLider) {
                $cedActual = DB::table('usuario')->where('usu_id', $uid)->value('usu_cedula');
                DB::table('usuario')->where('usu_id', $uid)->update([
                    'usu_tiene_acceso' => true,
                    'usu_username'     => $cedActual,
                    'usu_password'     => Hash::make($cedActual),
                ]);
                DB::table('usuario_rol')->updateOrInsert(
                    ['uro_id_usu' => $uid, 'uro_id_rol' => $extra['rol_lider_id']],
                    ['uro_fecha_inicio' => $now->toDateString(), 'uro_status' => true, 'uro_created_at' => $now]
                );
            }
        }

        $pco = DB::table('proyecto_comunidad')->where('pco_id_equ', $equId)->first();
        if (!$pco) {
            $codigoActualEq = DB::table('equipo')->where('equ_id', $equId)->value('equ_codigo') ?? $legacyCodigo;
            $pcoId = DB::table('proyecto_comunidad')->insertGetId([
                'pco_id_equ'                    => $equId,
                'pco_id_com'                    => $comId,
                'pco_id_tpr'                    => $tprId,
                'pco_id_mpr'                    => $mprId,
                'pco_id_pco_previo'             => $extra['pco_previo'] ?? null,
                'pco_justificacion_duplicidad'  => $extra['justificacion'] ?? null,
                'pco_resumen'                   => "Proyecto modelo oficial {$codigoActualEq}: {$titulo}.",
                'pco_linea_investigacion'       => 'Ingeniería de Software y Soberanía Tecnológica',
                'pco_proceso_investigacion'     => 'Investigación Acción Participativa Transformadora (IAPT)',
                'pco_tipo_investigacion'        => 'Tecnológico Aplicado',
                'pco_enfoque_investigacion'     => $traId % 2 === 0 ? 'Cuantitativo' : 'Cualitativo',
                'pco_metodologia_investigacion' => 'MERINDE / Scrum Adaptado',
                'pco_area_comunidad'            => 'Transformación Digital Comunitaria',
                'pco_localidad'                 => 'Acarigua - Araure, Edo. Portuguesa',
                'pco_fecha_limite'              => $now->copy()->addMonths(4)->toDateString(),
                'pco_fecha_aprobacion'          => $now->toDateString(),
                'pco_comunidad_aprobada'        => true,
                'pco_estado_postulacion'        => 'aprobada',
                'pco_status'                    => true,
                'pco_created_at'                => $now,
                'pco_updated_at'                => $now,
                'pco_id_usu_aprobado'           => $extra['prof_id'],
                'pco_id_usu_created'            => $extra['prof_id'],
            ]);
        } else {
            $pcoId = $pco->pco_id;
        }

        // Carta de presentación aprobada
        DB::table('carta_presentacion')->updateOrInsert(
            ['cpr_id_pco' => $pcoId],
            [
                'cpr_ruta_archivo'     => "cartas/carta_presentacion_{$pcoId}.pdf",
                'cpr_solicitada'       => true,
                'cpr_fecha_generacion' => $now->copy()->subDays(30)->toDateString(),
                'cpr_fecha_aprobacion' => $now->copy()->subDays(28)->toDateString(),
                'cpr_id_usu_created'   => $extra['coord_id'],
            ]
        );

        return ['equ_id' => $equId, 'pco_id' => $pcoId, 'integrantes' => $integrantes];
    }

    private function aplicarSnapshotCambioLiderYRetiro(int $equId, array $integrantes, int $profId, int $rolLiderId): void
    {
        if (count($integrantes) < 3) return;
        $now = now();
        $salienteUid = $integrantes[0];
        $entranteUid = $integrantes[1];
        $retiradoUid = end($integrantes);

        // Promover entrante si saliente aún figura como líder, y retirar al último
        DB::table('equipo_integrante')->where('ein_id_equ', $equId)->update(['ein_es_lider' => false]);
        DB::table('equipo_integrante')->where('ein_id_equ', $equId)->where('ein_id_usu', $entranteUid)->update(['ein_es_lider' => true, 'ein_status' => true]);
        $cedEntrante = DB::table('usuario')->where('usu_id', $entranteUid)->value('usu_cedula');
        DB::table('usuario')->where('usu_id', $entranteUid)->update([
            'usu_tiene_acceso' => true,
            'usu_username'     => $cedEntrante,
            'usu_password'     => Hash::make($cedEntrante),
        ]);
        DB::table('usuario_rol')->updateOrInsert(
            ['uro_id_usu' => $entranteUid, 'uro_id_rol' => $rolLiderId],
            ['uro_fecha_inicio' => $now->toDateString(), 'uro_status' => true, 'uro_created_at' => $now]
        );

        // Retirar al último estudiante
        DB::table('equipo_integrante')->where('ein_id_equ', $equId)->where('ein_id_usu', $retiradoUid)->update([
            'ein_status'      => false,
            'ein_fecha_salida'=> $now->toDateString(),
            'ein_motivo_baja' => 'Estudiante retirado por cambio de residencia justificado.',
        ]);

        $sal = DB::table('usuario')->where('usu_id', $salienteUid)->first();
        $ent = DB::table('usuario')->where('usu_id', $entranteUid)->first();

        $teeLider = $this->getOrCreateEventoId('Líder Cambiado');
        $snapshot = json_encode([
            'lider_saliente'           => trim("{$sal->usu_primer_nombre} {$sal->usu_primer_apellido} (C.I. {$sal->usu_cedula})"),
            'lider_entrante'           => trim("{$ent->usu_primer_nombre} {$ent->usu_primer_apellido} (C.I. {$ent->usu_cedula})"),
            'fecha'                    => $now->format('Y-m-d H:i:s'),
            'motivo'                   => 'Reasignación de liderazgo con respaldo histórico del avance previo.',
            'puntos_control_aprobados' => '2/3',
            'porcentaje_avance'        => 66.7,
            'estado_vinculacion'       => 'aprobada',
            'estado_carta'             => 'aprobada',
        ], JSON_UNESCAPED_UNICODE);

        DB::table('historial_equipo')->updateOrInsert(
            ['heq_id_equ' => $equId, 'heq_id_tee' => $teeLider],
            [
                'heq_motivo'         => 'Cambio de líder con snapshot histórico completo.',
                'heq_snapshot'       => $snapshot,
                'heq_fecha_evento'   => $now->toDateString(),
                'heq_created_at'     => $now,
                'heq_id_usu_created' => $profId,
            ]
        );
    }

    private function poblarPuntosYEntregables(int $equId, int $pcoId, array $integrantes, int $traId, int $profId, bool $todoCumplido): void
    {
        $now = now();
        $tepId = DB::table('tipos_encuentro_puntual')->value('tep_id');
        if (!$tepId && Schema::hasTable('tipos_encuentro_puntual')) {
            $tepId = DB::table('tipos_encuentro_puntual')->insertGetId(['tep_nombre' => 'Revisión Técnica Presencial', 'tep_activo' => true]);
        }

        $puntos = [
            ['orden' => 1, 'sem' => 4, 'nombre' => 'Punto de Control 1 — Diagnóstico Comunitario', 'ultimo' => false, 'cumplido' => true],
            ['orden' => 2, 'sem' => 8, 'nombre' => 'Punto de Control 2 — Planificación y Prototipo', 'ultimo' => false, 'cumplido' => true],
            ['orden' => 3, 'sem' => 12, 'nombre' => 'Punto de Control Final — Pre-Cierre de Trayecto', 'ultimo' => true, 'cumplido' => $todoCumplido],
        ];

        $pucIds = [];
        foreach ($puntos as $pt) {
            $puc = DB::table('punto_control')->where('puc_id_equ', $equId)->where('puc_orden', $pt['orden'])->first();
            if (!$puc) {
                $pucId = DB::table('punto_control')->insertGetId([
                    'puc_nombre'               => $pt['nombre'],
                    'puc_descripcion'          => 'Evaluación continua y verificación de avances del trayecto.',
                    'puc_criterios_evaluacion' => 'Validación de requisitos y acuerdos de encuentro.',
                    'puc_fecha_limite'         => $now->copy()->subDays(20 - ($pt['orden'] * 5))->toDateString(),
                    'puc_dias_aviso'           => 3,
                    'puc_orden'                => $pt['orden'],
                    'puc_semana'               => $pt['sem'],
                    'puc_es_ultimo_punto'      => $pt['ultimo'],
                    'puc_status'               => true,
                    'puc_id_tra'               => $traId,
                    'puc_id_equ'               => $equId,
                    'puc_created_at'           => $now,
                    'puc_updated_at'           => $now,
                    'puc_id_usu_created'       => $profId,
                ]);
            } else {
                $pucId = $puc->puc_id;
            }
            $pucIds[] = $pucId;

            if ($pt['cumplido'] || $pt['orden'] <= 2) {
                $seq = DB::table('seguimiento_equipo')->where('seq_id_equ', $equId)->where('seq_id_puc', $pucId)->first();
                if (!$seq) {
                    $seqId = DB::table('seguimiento_equipo')->insertGetId([
                        'seq_cumplido'             => true,
                        'seq_cumplio_previo'       => true,
                        'seq_fecha_cumplimiento'   => $now->copy()->subDays(10)->toDateString(),
                        'seq_cumplido_a_tiempo'    => true,
                        'seq_observaciones'        => $pt['ultimo'] ? 'Observaciones listas para Pre-Socialización.' : 'Avance satisfactorio validado por el docente.',
                        'seq_es_previa_socializacion' => $pt['ultimo'],
                        'seq_fecha_registro'       => $now->copy()->subDays(10)->toDateString(),
                        'seq_status'               => true,
                        'seq_estado_semaforo'      => 'positivo',
                        'seq_valoracion_avance'    => 90,
                        'seq_valoracion_literal'   => 'A',
                        'seq_nivel_logro'          => 'Logrado con Excelencia',
                        'seq_equivalencia_referencial' => '18 - 20',
                        'seq_aprobado_cualitativo' => true,
                        'seq_id_tipo_encuentro'    => $tepId,
                        'seq_id_equ'               => $equId,
                        'seq_id_puc'               => $pucId,
                        'seq_created_at'           => $now,
                        'seq_updated_at'           => $now,
                        'seq_id_usu_created'       => $profId,
                    ]);
                } else {
                    $seqId = $seq->seq_id;
                }

                // Acuerdo arrastrable en el punto 2
                if ($pt['orden'] === 2 && !DB::table('acuerdos_encuentro')->where('acue_id_seq', $seqId)->exists()) {
                    DB::table('acuerdos_encuentro')->insert([
                        'acue_id_seq'       => $seqId,
                        'acue_descripcion'  => 'Incorporar diagramas de despliegue actualizados y actas firmadas.',
                        'acue_estado'       => $todoCumplido ? 'rectificado' : 'pendiente',
                        'acue_fecha_limite' => $now->copy()->addDays(7)->toDateString(),
                        'created_at'        => $now,
                        'updated_at'        => $now,
                    ]);
                }

                foreach ($integrantes as $uid) {
                    DB::table('asistencia_punto_control')->updateOrInsert(
                        ['apc_id_seq' => $seqId, 'apc_id_usu' => $uid],
                        ['apc_asistio' => true, 'apc_justificado' => false, 'apc_participo' => true, 'apc_valoracion_literal' => 'A', 'apc_created_at' => $now, 'apc_updated_at' => $now, 'apc_id_usu_created' => $profId]
                    );
                }
            }
        }

        // Entregables en 3 estados: aprobado, rechazado y pendiente
        $tetId = DB::table('tipo_entregable_trayecto')->where('tet_trayecto_numero', $traId)->value('tet_id')
            ?? DB::table('tipo_entregable_trayecto')->value('tet_id') ?? 1;
        $cepId = DB::table('catalogo_entregables_pnfi')->where('cep_id_trayecto', $traId)->value('cep_id');

        $entregablesDef = [
            ['nombre' => "Informe_Fase_I_{$equId}.pdf", 'aprobado' => true,  'obs' => null],
            ['nombre' => "Manual_Borrador_{$equId}.pdf", 'aprobado' => false, 'obs' => 'Falta incluir diagrama E/R y diccionario de datos completo.'],
            ['nombre' => "Anexo_Final_{$equId}.pdf", 'aprobado' => null,  'obs' => null],
        ];

        foreach ($entregablesDef as $ed) {
            if (!DB::table('entregable')->where('entr_id_equ', $equId)->where('entr_nombre_archivo', $ed['nombre'])->exists()) {
                DB::table('entregable')->insert([
                    'entr_nombre_archivo'      => $ed['nombre'],
                    'entr_ruta'                => 'entregables/demo/' . $ed['nombre'],
                    'entr_version'             => '1.0',
                    'entr_es_entregable_final' => $ed['aprobado'] === null,
                    'entr_a_tiempo'            => true,
                    'entr_aprobado'            => $ed['aprobado'],
                    'entr_fecha_aprobacion'    => $ed['aprobado'] === true ? $now->toDateString() : null,
                    'entr_observacion_rechazo' => $ed['obs'],
                    'entr_fecha_subida'        => $now,
                    'entr_status'              => true,
                    'entr_id_equ'              => $equId,
                    'entr_id_tet'              => $tetId,
                    'entr_id_puc'              => $pucIds[0] ?? null,
                    'entr_id_cep'              => $cepId,
                    'entr_id_usu_aprobado'     => $ed['aprobado'] !== null ? $profId : null,
                    'entr_id_usu_created'      => $integrantes[0] ?? $profId,
                ]);
            }
        }
    }

    private function poblarPreSocYFinal(int $equId, int $pcoId, int $traId, array $integrantes, int $profId, string $modo, ?string $pin = null, ?string $token = null): void
    {
        $now = now();
        $tsoPreId = DB::table('tipo_socializacion')->where('tso_orden', 1)->value('tso_id') ?? 1;
        $tsoFinId = DB::table('tipo_socializacion')->where('tso_orden', 2)->value('tso_id') ?? 2;

        // Pre-Socialización
        $socPre = DB::table('socializacion')->where('soc_id_equ', $equId)->where('soc_id_tso', $tsoPreId)->first();
        if (!$socPre) {
            $socPreId = DB::table('socializacion')->insertGetId([
                'soc_id_equ'        => $equId,
                'soc_id_tra'        => $traId,
                'soc_id_tso'        => $tsoPreId,
                'soc_fecha'         => $now->copy()->subDays(12)->toDateString(),
                'soc_hora'          => '09:00:00',
                'soc_lugar'         => 'Sala de Proyectos UPTP',
                'soc_apto'          => true,
                'soc_observaciones' => $modo === 'selectiva' ? 'Pre-socialización selectiva: 1 estudiante bloqueado por defensa incompleta.' : 'Equipo Apto para Socialización Final.',
                'soc_status'        => true,
                'soc_created_at'    => $now,
                'soc_updated_at'    => $now,
                'soc_id_usu_created'=> $profId,
            ]);
        } else {
            $socPreId = $socPre->soc_id;
        }

        foreach ($integrantes as $idx => $uid) {
            $avanza = !($modo === 'selectiva' && $idx === count($integrantes) - 1);
            DB::table('integrante_socializacion')->updateOrInsert(
                ['iso_id_soc' => $socPreId, 'iso_id_usu' => $uid],
                [
                    'iso_asistio'       => $avanza,
                    'iso_avanza'        => $avanza,
                    'iso_justificacion' => $avanza ? 'Apto para avanzar a Socialización Final.' : 'No asistió ni consignó avances técnicos requeridos en Pre-Socialización.',
                    'iso_created_at'    => $now,
                    'iso_id_usu_created'=> $profId,
                ]
            );
            if (!$avanza) {
                DB::table('usuario')->where('usu_id', $uid)->update(['usu_estado_academico' => 'aplazado']);
            }
        }

        // Socialización Final
        $socFin = DB::table('socializacion')->where('soc_id_equ', $equId)->where('soc_id_tso', $tsoFinId)->first();
        $aprobVal = match ($modo) {
            'aprobado' => true,
            'aplazado' => false,
            default    => null,
        };
        if (!$socFin) {
            $socFinId = DB::table('socializacion')->insertGetId([
                'soc_id_equ'        => $equId,
                'soc_id_tra'        => $traId,
                'soc_id_tso'        => $tsoFinId,
                'soc_id_soc_previa' => $socPreId,
                'soc_fecha'         => $now->toDateString(),
                'soc_hora'          => '10:00:00',
                'soc_lugar'         => 'Auditorio Principal UPTP Acarigua',
                'soc_apto'          => true,
                'soc_aprobado'      => $aprobVal,
                'soc_observaciones' => '[CD/INFORME ENTREGADO] Socialización Final oficial.',
                'soc_status'        => true,
                'soc_created_at'    => $now,
                'soc_updated_at'    => $now,
                'soc_id_usu_created'=> $profId,
            ]);
        }

        if ($pin || $token) {
            DB::table('proyecto_comunidad')->where('pco_id', $pcoId)->update([
                'pin_defensa'            => $pin,
                'token_jurado'           => $token,
                'token_jurado_expira_at' => $now->copy()->addHours(12),
            ]);
        }
    }

    private function evaluar4ActoresOficiales(
        EvaluacionTrayectoService $evalSvc,
        InstrumentosPstService $instSvc,
        int $pcoId,
        int $equId,
        int $traId,
        array $integrantes,
        int $profId,
        string $resultadoModo
    ): void {
        if (DB::table('actas_finales_trayecto')->where('id_proyecto', $pcoId)->where('cerrada', true)->exists()) {
            return;
        }

        $evalSvc->inicializarRecorridoProyecto($pcoId, $equId, $traId);
        // Semestre 1 culminado
        DB::table('recorrido_evaluacion_semestral')
            ->where('id_proyecto', $pcoId)
            ->where('semestre', 'Semestre 1')
            ->update([
                'nota_tutor'                 => $resultadoModo === 'aplazado' ? 13.00 : 18.00,
                'nota_docente'               => $resultadoModo === 'aplazado' ? 13.00 : 18.00,
                'nota_comunidad'             => $resultadoModo === 'aplazado' ? 13.50 : 18.50,
                'nota_cuantitativa_semestre' => $resultadoModo === 'aplazado' ? 13.20 : 18.20,
                'estado_semestre'            => 'Culminado',
                'updated_at'                 => now(),
            ]);

        $factor = $resultadoModo === 'aplazado' ? 0.62 : 0.94;
        $actores = ['docente_proyecto', 'jurado', 'comunidad', 'estudiante'];

        foreach ($actores as $actor) {
            $plantillas = $instSvc->obtenerPlantillasPorTrayectoYActor($traId, $actor);
            foreach ($plantillas as $pl) {
                $respGrupales = [];
                foreach ($pl['secciones_grupales'] ?? [] as $sec) {
                    foreach ($sec['items'] as $it) {
                        $respGrupales[$it['codigo']] = round((float) $it['max'] * $factor, 2);
                    }
                }
                $respIndiv = [];
                foreach ($integrantes as $uid) {
                    $itemsUid = [];
                    foreach ($pl['seccion_individual']['items'] ?? [] as $it) {
                        if (!empty($pl['es_autoevaluacion'])) {
                            $itemsUid[$it['codigo']] = $resultadoModo === 'aplazado' ? 0.5 : 1.0;
                        } else {
                            $itemsUid[$it['codigo']] = round((float) $it['max'] * $factor, 2);
                        }
                    }
                    $respIndiv[(string) $uid] = [
                        'items'       => $itemsUid,
                        'observacion' => $resultadoModo === 'aplazado' ? 'Presentó debilidades técnicas en la defensa.' : 'Excelente dominio técnico y vinculación comunitaria.',
                    ];
                }

                $evalSvc->guardarInstrumentoOficial([
                    'id_proyecto'             => $pcoId,
                    'id_equipo'               => $equId,
                    'trayecto'                => $traId,
                    'actor'                   => $actor,
                    'codigo_instrumento'      => $pl['codigo'],
                    'id_evaluador_usu'        => $profId,
                    'nombre_evaluador'        => match ($actor) {
                        'jurado'           => 'Prof. Elena Rivas (Jurado)',
                        'comunidad'        => 'Carmen Salazar (Vocera Comunal)',
                        'estudiante'       => 'Colectivo Estudiantil',
                        default            => 'Prof. Carlos Pérez',
                    },
                    'cedula_evaluador'        => match ($actor) {
                        'jurado'    => '15000002',
                        'comunidad' => '18111001',
                        default     => '00000002',
                    },
                    'cargo_institucion'       => 'PNFI UPTP Acarigua',
                    'respuestas_grupales'     => $respGrupales,
                    'respuestas_individuales' => $respIndiv,
                    'observaciones'           => "Evaluación oficial PST {$traId} ({$actor}) consolidada.",
                    'es_transcripcion_fisica' => false,
                ]);
            }
        }

        if (in_array($resultadoModo, ['aprobado', 'aplazado'], true)) {
            $evalSvc->cerrarActaFinalOficial($pcoId, [
                'ciudad_acta'                 => 'Acarigua',
                'hora_acta'                   => '10:30 AM',
                'jurado_institucional_nombre' => 'Ing. Elena Rivas',
                'jurado_institucional_cedula' => '15000002',
                'vocero_comunidad_nombre'     => 'Carmen Salazar',
                'vocero_comunidad_cedula'     => '18111001',
            ]);
        }
    }

    private function getOrCreateEventoId(string $nombre): int
    {
        $id = DB::table('tipo_evento_equipo')->where('tee_nombre', $nombre)->value('tee_id');
        if ($id) return $id;
        return DB::table('tipo_evento_equipo')->insertGetId([
            'tee_nombre'     => $nombre,
            'tee_status'     => true,
            'tee_created_at' => now(),
            'tee_updated_at' => now(),
        ]);
    }
}
