<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $plantilla['titulo'] }} - {{ $equipo->equ_codigo }}</title>
    <style>
        @page { margin: 23mm 13mm 18mm 13mm; size: letter portrait; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 8.2pt; color: #111; line-height: 1.25; }
@include('pdf.partials.membrete_css')
        .header { text-align: center; border-bottom: 2px solid #a71d2a; padding-bottom: 4px; margin-bottom: 6px; }
        .header p.inst { font-size: 7.5pt; font-weight: bold; text-transform: uppercase; color: #333; }
        .header h1 { font-size: 10.5pt; color: #111; text-transform: uppercase; margin-top: 3px; }
        .header h2 { font-size: 8.5pt; color: #a71d2a; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        th { background: #e9ecef; color: #111; font-size: 7.8pt; padding: 3px 4px; border: 1px solid #333; text-align: left; }
        td { border: 1px solid #333; padding: 2.5px 4px; font-size: 7.8pt; vertical-align: middle; }
        .sec-row td { background: #dee2e6; font-weight: bold; font-size: 8pt; }
        .sub-row td { background: #f8f9fa; font-weight: bold; text-align: right; }
        .text-center { text-align: center; }
        .text-end { text-align: right; }
        .fw-bold { font-weight: bold; }
        .obs-box { border: 1px solid #333; min-height: 44px; padding: 4px 6px; margin-bottom: 6px; font-size: 8pt; }
        .footer { font-size: 7pt; color: #555; text-align: center; margin-top: 4px; }
    </style>
</head>
<body>
@include('pdf.partials.membrete_institucional')
@php
    $esRelleno = ($modo ?? 'blanco') === 'relleno' && !empty($registroGuardado);
    $integrantesActivos = $equipo->integrantes->where('ein_status', true)->values();
    $maxColsEst = max(5, min(10, $integrantesActivos->count()));
    $fechaPrint = $esRelleno && $registroGuardado->einst_fecha_evaluacion
        ? \Carbon\Carbon::parse($registroGuardado->einst_fecha_evaluacion)->format('d/m/Y')
        : ($socFinal?->soc_fecha ? \Carbon\Carbon::parse($socFinal->soc_fecha)->format('d/m/Y') : '____/____/______');
@endphp

    <div class="header">
        <p class="inst">
            República Bolivariana de Venezuela &bull; UPTP "Juan de Jesús Montilla" &bull; PNFI — Sede Acarigua
        </p>
        <h1>{{ $plantilla['titulo'] }}</h1>
        <h2>{{ $plantilla['subtitulo'] }}</h2>
    </div>

    <table>
        <tr>
            <td style="width: 15%;" class="fw-bold">Fecha:</td>
            <td style="width: 25%;">{{ $fechaPrint }}</td>
            <td style="width: 20%;" class="fw-bold">Lapso Académico:</td>
            <td style="width: 18%;">{{ $periodo ?? '______' }}</td>
            <td style="width: 22%;" class="fw-bold text-center">Modo: {{ $esRelleno ? 'RELLENO' : 'EN BLANCO' }}</td>
        </tr>
        <tr>
            <td class="fw-bold">Título del PST:</td>
            <td colspan="4" class="fw-bold">{{ $equipo->equ_codigo }} — {{ $equipo->equ_titulo }} ({{ $equipo->trayecto?->tra_nombre ?? "PST {$trayectoNum}" }})</td>
        </tr>
        <tr>
            <td class="fw-bold">Comunidad:</td>
            <td colspan="2">{{ $proyecto?->comunidad?->com_nombre ?? 'Por definir' }}</td>
            <td class="fw-bold">Sección / Docente:</td>
            <td>{{ $equipo->seccion?->sec_codigo ?? '—' }} / {{ $docente ? "{$docente->usu_primer_nombre} {$docente->usu_primer_apellido}" : '—' }}</td>
        </tr>
    </table>

    <!-- Equipo de Trabajo -->
    <table>
        <thead>
            <tr>
                <th style="width: 7%;" class="text-center">Nº</th>
                <th style="width: 58%;">NOMBRES Y APELLIDOS (Equipo compuesto por {{ $integrantesActivos->count() }} participantes)</th>
                <th style="width: 20%;" class="text-center">CÉDULA</th>
                <th style="width: 15%;" class="text-center">NOTA ({{ $plantilla['puntaje_max_total'] }} / 20 pts)</th>
            </tr>
        </thead>
        <tbody>
            @for($i = 0; $i < $maxColsEst; $i++)
                @php
                    $integ = $integrantesActivos[$i] ?? null;
                    $uid = $integ?->ein_id_usu;
                    $detEst = ($esRelleno && $uid && isset($respuestasIndividuales[(string)$uid])) ? $respuestasIndividuales[(string)$uid] : null;
                @endphp
                <tr>
                    <td class="text-center fw-bold">{{ $i + 1 }}</td>
                    <td>{{ $integ ? "{$integ->usuario?->usu_primer_apellido} {$integ->usuario?->usu_primer_nombre}" : '' }}</td>
                    <td class="text-center">{{ $integ?->usuario?->usu_cedula ?? '' }}</td>
                    <td class="text-center fw-bold">
                        @if($detEst)
                            {{ number_format((float)$detEst['total_escala_planilla'], 2) }} / {{ number_format((float)$detEst['nota_escala_20'], 2) }}
                        @else
                            &nbsp;
                        @endif
                    </td>
                </tr>
            @endfor
        </tbody>
    </table>

    <!-- Secciones Grupales -->
    @if(!empty($plantilla['secciones_grupales']))
        <table>
            <thead>
                <tr>
                    <th style="width: 80%;">INDICADORES GRUPALES (Puntaje máximo según instrumento oficial)</th>
                    <th style="width: 10%;" class="text-center">MAX</th>
                    <th style="width: 10%;" class="text-center">Ptos.</th>
                </tr>
            </thead>
            <tbody>
                @php $acumGrupal = 0; @endphp
                @foreach($plantilla['secciones_grupales'] as $sec)
                    @php $subSec = 0; @endphp
                    <tr class="sec-row">
                        <td colspan="3">{{ $sec['titulo'] }}</td>
                    </tr>
                    @foreach($sec['items'] as $item)
                        @php
                            $val = $esRelleno ? ($respuestasGrupales[$item['codigo']] ?? null) : null;
                            if ($val !== null) $subSec += (float) $val;
                        @endphp
                        <tr>
                            <td>{{ $item['label'] }}</td>
                            <td class="text-center fw-bold">{{ number_format((float)$item['max'], 2) }}</td>
                            <td class="text-center fw-bold">{{ $val !== null ? number_format((float)$val, 2) : '' }}</td>
                        </tr>
                    @endforeach
                    @php $acumGrupal += $subSec; @endphp
                    <tr class="sub-row">
                        <td>SUB-TOTAL {{ $sec['codigo'] }}</td>
                        <td class="text-center">{{ number_format((float)$sec['subtotal_max'], 2) }}</td>
                        <td class="text-center">{{ $esRelleno ? number_format($subSec, 2) : '' }}</td>
                    </tr>
                @endforeach
                <tr class="sub-row">
                    <td>SUB-TOTAL GRUPAL</td>
                    <td class="text-center">{{ number_format((float)$plantilla['puntaje_max_grupal'], 2) }}</td>
                    <td class="text-center">{{ $esRelleno ? number_format((float)$registroGuardado->einst_subtotal_grupal, 2) : '' }}</td>
                </tr>
            </tbody>
        </table>
    @endif

    <!-- Matriz Individual D.- PERTINENCIA DEL ESTUDIANTE -->
    @if(!empty($plantilla['seccion_individual']))
        @php $secInd = $plantilla['seccion_individual']; @endphp
        @if(!empty($secInd['nota_actor']))
            <div style="font-size: 7.4pt; font-weight: bold; color: #a71d2a; margin-bottom: 2px;">{{ $secInd['nota_actor'] }}</div>
        @endif
        <table>
            <thead>
                <tr>
                    <th style="width: 52%;">{{ $secInd['titulo'] }}</th>
                    <th style="width: 8%;" class="text-center">MAX</th>
                    @for($c = 1; $c <= $maxColsEst; $c++)
                        <th class="text-center" style="width: {{ round(40 / $maxColsEst, 1) }}%;">{{ $c }}</th>
                    @endfor
                </tr>
            </thead>
            <tbody>
                @foreach($secInd['items'] as $item)
                    <tr>
                        <td>{{ $item['label'] }}</td>
                        <td class="text-center fw-bold">{{ number_format((float)$item['max'], 2) }}</td>
                        @for($c = 0; $c < $maxColsEst; $c++)
                            @php
                                $integ = $integrantesActivos[$c] ?? null;
                                $uid = $integ?->ein_id_usu;
                                $valInd = ($esRelleno && $uid && isset($respuestasIndividuales[(string)$uid]['items'][$item['codigo']]))
                                    ? $respuestasIndividuales[(string)$uid]['items'][$item['codigo']] : null;
                            @endphp
                            <td class="text-center">{{ $valInd !== null ? number_format((float)$valInd, 2) : '' }}</td>
                        @endfor
                    </tr>
                @endforeach
                <tr class="sub-row">
                    <td>SUB-TOTAL INDIVIDUAL ({{ $secInd['codigo'] }})</td>
                    <td class="text-center">{{ number_format((float)$secInd['subtotal_max'], 2) }}</td>
                    @for($c = 0; $c < $maxColsEst; $c++)
                        @php
                            $integ = $integrantesActivos[$c] ?? null;
                            $uid = $integ?->ein_id_usu;
                            $subI = ($esRelleno && $uid && isset($respuestasIndividuales[(string)$uid]['subtotal_individual']))
                                ? $respuestasIndividuales[(string)$uid]['subtotal_individual'] : null;
                        @endphp
                        <td class="text-center">{{ $subI !== null ? number_format((float)$subI, 2) : '' }}</td>
                    @endfor
                </tr>
                <tr class="sub-row">
                    <td>TOTAL (SUB-TOTAL GRUPAL + SUB-TOTAL INDIVIDUAL)</td>
                    <td class="text-center">{{ number_format((float)$plantilla['puntaje_max_total'], 2) }}</td>
                    @for($c = 0; $c < $maxColsEst; $c++)
                        @php
                            $integ = $integrantesActivos[$c] ?? null;
                            $uid = $integ?->ein_id_usu;
                            $totE = ($esRelleno && $uid && isset($respuestasIndividuales[(string)$uid]['total_escala_planilla']))
                                ? $respuestasIndividuales[(string)$uid]['total_escala_planilla'] : null;
                        @endphp
                        <td class="text-center" style="color: #a71d2a;">{{ $totE !== null ? number_format((float)$totE, 2) : '' }}</td>
                    @endfor
                </tr>
            </tbody>
        </table>
    @endif

    <div class="obs-box">
        <strong>OBSERVACIONES Y/O RECOMENDACIONES:</strong><br>
        {{ $esRelleno ? ($registroGuardado->einst_observaciones ?: 'Sin observaciones adicionales.') : '' }}
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 35%;">NOMBRES Y APELLIDOS ({{ strtoupper($plantilla['actor_label']) }})</th>
                <th style="width: 18%;" class="text-center">CÉDULA</th>
                <th style="width: 25%;">CARGO / INSTITUCIÓN</th>
                <th style="width: 22%;" class="text-center">FIRMA / SELLO</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $esRelleno ? $registroGuardado->einst_nombre_evaluador : '' }}</td>
                <td class="text-center">{{ $esRelleno ? ($registroGuardado->einst_cedula_evaluador ?? '') : '' }}</td>
                <td>{{ $esRelleno ? ($registroGuardado->einst_cargo_institucion ?? '') : '' }}</td>
                <td style="height: 24px;">&nbsp;</td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        Instrumento Oficial PNFI — UPTP "Juan de Jesús Montilla" &bull; {{ $esRelleno && $registroGuardado->einst_es_transcripcion_fisica ? 'Transcrito desde planilla física' : 'SISCON-PST' }}
    </div>
</body>
</html>
