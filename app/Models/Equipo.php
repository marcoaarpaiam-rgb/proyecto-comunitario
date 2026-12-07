<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Equipo extends Model
{
    protected $table = 'equipo';
    protected $primaryKey = 'equ_id';
    public $timestamps = false;

    protected $fillable = [
        'equ_codigo',
        'equ_titulo',
        'equ_justificacion_duplicidad',
        'equ_justificacion_cupo',
        'equ_justificacion_cupo_motivo',
        'equ_status',
        'equ_created_at',
        'equ_updated_at',
        'equ_id_sec',
        'equ_id_tra',
        'equ_id_usu_created',
        'equ_id_usu_updated',
    ];

    protected $casts = [
        'equ_status'             => 'boolean',
        'equ_justificacion_cupo' => 'boolean',
    ];

    public function seccion()
    {
        return $this->belongsTo(Seccion::class, 'equ_id_sec', 'sec_id');
    }

    public function trayecto()
    {
        return $this->belongsTo(Trayecto::class, 'equ_id_tra', 'tra_id');
    }

    public function historial()
    {
        return $this->hasMany(HistorialEquipo::class, 'heq_id_equ', 'equ_id');
    }

    public function integrantes()
    {
        return $this->hasMany(EquipoIntegrante::class, 'ein_id_equ', 'equ_id')->where('ein_status', true);
    }

    public function todosIntegrantes()
    {
        return $this->hasMany(EquipoIntegrante::class, 'ein_id_equ', 'equ_id');
    }

    public function tutor()
    {
        return $this->hasOne(Tutor::class, 'tut_id_equ', 'equ_id');
    }

    public function proyectoComunidad()
    {
        return $this->hasOne(ProyectoComunidad::class, 'pco_id_equ', 'equ_id');
    }

    public function puntosControl()
    {
        return $this->hasMany(PuntoControl::class, 'puc_id_equ', 'equ_id');
    }

    public function seguimientos()
    {
        return $this->hasMany(SeguimientoEquipo::class, 'seq_id_equ', 'equ_id');
    }

    public function socializaciones()
    {
        return $this->hasMany(Socializacion::class, 'soc_id_equ', 'equ_id');
    }

    public function entregables()
    {
        return $this->hasMany(Entregable::class, 'entr_id_equ', 'equ_id');
    }

    public function cartaPresentacion()
    {
        return $this->hasOneThrough(
            \App\Models\CartaPresentacion::class,
            \App\Models\ProyectoComunidad::class,
            'pco_id_equ', // FK en proyecto_comunidad → equipo
            'cpr_id_pco', // FK en carta_presentacion → proyecto_comunidad
            'equ_id',     // PK en equipo
            'pco_id'      // PK en proyecto_comunidad
        );
    }

    public function resultadoProyecto()
    {
        return $this->hasOneThrough(
            \App\Models\ResultadoProyecto::class,
            \App\Models\ProyectoComunidad::class,
            'pco_id_equ',
            'rpr_id_pco',
            'equ_id',
            'pco_id'
        );
    }

    public function notificaciones()
    {
        return $this->hasMany(Notificacion::class, 'not_id_equ', 'equ_id');
    }

    public function lider()
    {
        return $this->hasOne(EquipoIntegrante::class, 'ein_id_equ', 'equ_id')
            ->where('ein_es_lider', true)->where('ein_status', true);
    }

    public function getCodigoArchivoAttribute(): string
    {
        return str_replace(['/', '\\'], '-', $this->equ_codigo);
    }

    /**
     * Obtiene el número de semestre del equipo (1 al 8) según la sección.
     */
    public function getSemestreNumero(): int
    {
        if ($this->seccion) {
            return $this->seccion->getSemestreNumero();
        }

        if (!empty($this->equ_codigo) && preg_match('/-(\d{3})-/', (string) $this->equ_codigo, $m)) {
            $digito = (int) substr($m[1], 0, 1);
            if ($digito >= 1 && $digito <= 8) {
                return $digito;
            }
        }

        if (!empty($this->equ_id_tra)) {
            return (int) $this->equ_id_tra;
        }

        return 1;
    }

    public function esSemestreImpar(): bool
    {
        return $this->getSemestreNumero() % 2 !== 0;
    }

    public function esSemestrePar(): bool
    {
        return $this->getSemestreNumero() % 2 === 0;
    }

    /**
     * Indica si el equipo tiene un Acta Final cerrada (Aprobado o Aplazado),
     * bloqueando cualquier edición de integrantes, comunidad, puntos de control o notas.
     */
    public function estaCerradoPorActa(): bool
    {
        return self::estaCerradoPorActaId((int) $this->equ_id);
    }

    public static function estaCerradoPorActaId(int $equId): bool
    {
        if (\Illuminate\Support\Facades\DB::table('proyecto_comunidad')
            ->where('pco_id_equ', $equId)
            ->where('pco_cerrado_aplazado', true)
            ->exists()) {
            return true;
        }

        return \Illuminate\Support\Facades\DB::table('actas_finales_trayecto')
            ->where('id_equipo', $equId)
            ->where('cerrada', true)
            ->exists();
    }

    /**
     * Calcula el prefijo oficial PNFI-ACA{TRAYECTO}{SEMESTRE}-{SECCION} para una sección.
     */
    public static function prefijoOficialSeccion(Seccion $seccion, ?int $semestreOverride = null): array
    {
        $seccion->loadMissing('trayecto.pnf');
        $traBase = (int) ($seccion->trayecto?->tra_numero ?? 1);

        preg_match('/\d/', (string) $seccion->sec_codigo, $matches);
        if (isset($matches[0])) {
            $semestre = (int) $matches[0];
        } elseif ($semestreOverride !== null && $semestreOverride > 0) {
            $semestre = $semestreOverride;
        } else {
            $semestre = max(1, ($traBase * 2) - 1);
        }

        $traNum = (int) ceil($semestre / 2);
        $sede = strtoupper((string) config('siscon.sede', 'ACA'));
        $pnf = strtoupper((string) ($seccion->trayecto?->pnf?->pnf_siglas ?? 'PNFI'));

        return [
            'prefix'   => "{$pnf}-{$sede}{$traNum}{$semestre}-{$seccion->sec_codigo}",
            'tra_num'  => $traNum,
            'semestre' => $semestre,
        ];
    }

    /**
     * Recalcula el denominador /{TOTAL} (y normaliza prefijo/números legacy si se solicita)
     * en todos los equipos de una sección, evitando colisiones de clave única.
     */
    public static function recalcularCodigosSeccion(
        int $secId,
        ?int $totalForzado = null,
        ?int $userId = null,
        bool $normalizarLegacy = false
    ): int {
        $seccion = Seccion::with('trayecto.pnf')->find($secId);
        if (!$seccion) {
            return 0;
        }

        ['prefix' => $prefix] = self::prefijoOficialSeccion($seccion);
        $prefixRegex = '/^' . preg_quote($prefix, '/') . '-(\d+)\/\d+$/';

        $activos = self::where('equ_id_sec', $secId)
            ->where('equ_status', true)
            ->orderBy('equ_id')
            ->get();

        if ($activos->isEmpty() && !$normalizarLegacy) {
            return 0;
        }

        // Determinar números asignados a los equipos activos
        $usados = [];
        $numerosPorId = [];
        $pendientes = [];

        foreach ($activos as $eq) {
            if (!$normalizarLegacy && preg_match($prefixRegex, (string) $eq->equ_codigo, $m)) {
                $nro = (int) $m[1];
                if (!in_array($nro, $usados, true)) {
                    $usados[] = $nro;
                    $numerosPorId[$eq->equ_id] = $nro;
                    continue;
                }
            }
            $pendientes[] = $eq;
        }

        $sigNro = 1;
        foreach ($pendientes as $eq) {
            while (in_array($sigNro, $usados, true)) {
                $sigNro++;
            }
            $usados[] = $sigNro;
            $numerosPorId[$eq->equ_id] = $sigNro;
        }

        $maxNro = empty($usados) ? 0 : max($usados);
        $totalActivos = $activos->count();
        $totalFinal = $totalForzado !== null
            ? max($totalForzado, $maxNro, $totalActivos)
            : max($maxNro, $totalActivos);

        $asignaciones = [];
        foreach ($activos as $eq) {
            $nuevoCodigo = "{$prefix}-{$numerosPorId[$eq->equ_id]}/{$totalFinal}";
            if ($nuevoCodigo !== $eq->equ_codigo) {
                $asignaciones[$eq->equ_id] = $nuevoCodigo;
            }
        }

        if ($normalizarLegacy) {
            $inactivos = self::where('equ_id_sec', $secId)
                ->where('equ_status', false)
                ->orderBy('equ_id')
                ->get();

            $nroInact = $maxNro;
            foreach ($inactivos as $eqIn) {
                $nroInact++;
                $sufijoDis = str_contains((string) $eqIn->equ_codigo, '#DIS') ? "#DIS{$eqIn->equ_id}" : '';
                $denInact = max(1, $totalFinal);
                $nuevoCodigo = "{$prefix}-{$nroInact}/{$denInact}{$sufijoDis}";
                if ($nuevoCodigo !== $eqIn->equ_codigo) {
                    $asignaciones[$eqIn->equ_id] = $nuevoCodigo;
                }
            }
        }

        if (empty($asignaciones)) {
            return $totalFinal;
        }

        $db = \Illuminate\Support\Facades\DB::connection();
        $ejecutar = function () use ($asignaciones, $userId) {
            $ahora = now();
            $valoresDestino = array_values($asignaciones);
            // Liberar posibles colisiones con inactivos previos que no tenían sufijo #DIS
            \Illuminate\Support\Facades\DB::table('equipo')
                ->whereIn('equ_codigo', $valoresDestino)
                ->whereNotIn('equ_id', array_keys($asignaciones))
                ->where('equ_status', false)
                ->get(['equ_id', 'equ_codigo'])
                ->each(function ($inactivo) use ($ahora, $userId) {
                    \Illuminate\Support\Facades\DB::table('equipo')
                        ->where('equ_id', $inactivo->equ_id)
                        ->update([
                            'equ_codigo'         => str_contains($inactivo->equ_codigo, '#DIS')
                                ? $inactivo->equ_codigo
                                : ($inactivo->equ_codigo . '#DIS' . $inactivo->equ_id),
                            'equ_updated_at'     => $ahora,
                            'equ_id_usu_updated' => $userId,
                        ]);
                });

            // Paso 1: prefijo temporal para evitar colisiones de índice UNIQUE en equ_codigo
            foreach ($asignaciones as $equId => $nuevoCodigo) {
                \Illuminate\Support\Facades\DB::table('equipo')
                    ->where('equ_id', $equId)
                    ->update([
                        'equ_codigo'         => '__TMP_' . $equId,
                        'equ_updated_at'     => $ahora,
                        'equ_id_usu_updated' => $userId,
                    ]);
            }
            // Paso 2: código oficial definitivo
            foreach ($asignaciones as $equId => $nuevoCodigo) {
                \Illuminate\Support\Facades\DB::table('equipo')
                    ->where('equ_id', $equId)
                    ->update([
                        'equ_codigo'         => $nuevoCodigo,
                        'equ_updated_at'     => $ahora,
                        'equ_id_usu_updated' => $userId,
                    ]);
            }
        };

        if ($db->transactionLevel() > 0) {
            $ejecutar();
        } else {
            $db->transaction($ejecutar);
        }

        return $totalFinal;
    }
}