<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Planilla Autoevaluación PST - {{ $equipo->equ_codigo }}</title>
    <style>
        @page { margin: 23mm 13mm 18mm 13mm; size: letter portrait; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 8.3pt; color: #111; line-height: 1.25; }
@include('pdf.partials.membrete_css')
        .boleta { border: 1.5px solid #333; padding: 7px 10px; margin-bottom: 10px; page-break-inside: avoid; }
        .header { text-align: center; border-bottom: 2px solid #a71d2a; padding-bottom: 4px; margin-bottom: 7px; }
        .header h1 { font-size: 10.5pt; text-transform: uppercase; color: #a71d2a; }
        .header h2 { font-size: 8.5pt; font-weight: bold; color: #222; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        th { background: #e9ecef; color: #111; font-size: 8pt; padding: 3.5px 5px; border: 1px solid #333; text-align: left; }
        td { border: 1px solid #333; padding: 3px 5px; font-size: 8pt; vertical-align: middle; }
        .text-center { text-align: center; }
        .fw-bold { font-weight: bold; }
        .meta-line { font-size: 8.3pt; margin-bottom: 6px; }
        .footer { font-size: 7pt; color: #555; text-align: center; margin-top: 4px; }
    </style>
</head>
<body>
@include('pdf.partials.membrete_institucional')
@php
    $esRelleno = ($modo ?? 'blanco') === 'relleno';
    $integrantesActivos = $equipo->integrantes->where('ein_status', true)->values();
    $boletas = $esRelleno && $integrantesActivos->isNotEmpty()
        ? $integrantesActivos
        : collect([null, null]); // En blanco: 2 boletas por hoja igual que el PDF pág. 26
    $itemsAe = $plantilla['seccion_individual']['items'] ?? [];
@endphp

@foreach($boletas as $integ)
    @php
        $uid = $integ?->ein_id_usu;
        $detEst = ($esRelleno && $uid && isset($respuestasIndividuales[(string)$uid])) ? $respuestasIndividuales[(string)$uid] : null;
        $itemsEst = $detEst['items'] ?? [];
        $subTotalEst = $detEst['subtotal_individual'] ?? null;
    @endphp
    <div class="boleta">
        <div class="header">
            <h1>AUTO EVALUACIÓN</h1>
            <h2>Valor: 10%; Actor que evalúa: ESTUDIANTE — PST {{ $trayectoNum }}</h2>
        </div>

        <div class="meta-line">
            <strong>Fecha:</strong> {{ $esRelleno ? now()->format('d/m/Y') : '____/____/______' }}
            &nbsp;&nbsp;&nbsp;&nbsp;
            <strong>Lapso Académico:</strong> {{ $periodo ?? '________' }}
            &nbsp;&nbsp;&nbsp;&nbsp;
            <strong>CÓDIGO PST:</strong> {{ $equipo->equ_codigo }}
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 55%;">NOMBRES Y APELLIDOS</th>
                    <th style="width: 22%;" class="text-center">CÉDULA</th>
                    <th style="width: 23%;" class="text-center">FIRMA</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="fw-bold">{{ $integ ? "{$integ->usuario?->usu_primer_apellido} {$integ->usuario?->usu_primer_nombre}" : '' }}&nbsp;</td>
                    <td class="text-center">{{ $integ?->usuario?->usu_cedula ?? '' }}</td>
                    <td>&nbsp;</td>
                </tr>
            </tbody>
        </table>

        <table>
            <thead>
                <tr>
                    <th style="width: 70%;">¿Cómo ha sido mi desempeño?</th>
                    <th style="width: 10%;" class="text-center">Siempre<br>1</th>
                    <th style="width: 10%;" class="text-center">A veces<br>0,50</th>
                    <th style="width: 10%;" class="text-center">Nunca<br>0</th>
                </tr>
            </thead>
            <tbody>
                @foreach($itemsAe as $it)
                    @php $val = isset($itemsEst[$it['codigo']]) ? (float) $itemsEst[$it['codigo']] : null; @endphp
                    <tr>
                        <td>{{ $it['label'] }}</td>
                        <td class="text-center fw-bold">{{ $val !== null && abs($val - 1.0) < 0.01 ? 'X (1)' : '' }}</td>
                        <td class="text-center fw-bold">{{ $val !== null && abs($val - 0.5) < 0.01 ? 'X (0,50)' : '' }}</td>
                        <td class="text-center fw-bold">{{ $val !== null && abs($val) < 0.01 ? 'X (0)' : '' }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td class="text-end fw-bold">Total:</td>
                    <td colspan="3" class="text-center fw-bold" style="color: #a71d2a;">
                        {{ $subTotalEst !== null ? number_format((float)$subTotalEst, 2) : '____' }} / 10 ptos.
                    </td>
                </tr>
            </tbody>
        </table>

        <div class="footer">
            Elaborado por: Alvarado, L., Bencomo, P., Canela, M., Colmenares, D. Actualizado por Alvarado (enero, 2018) — Coordinación PNFI
        </div>
    </div>
@endforeach
</body>
</html>
