<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $tipo === 'visitas' ? 'Control de Visitas PST' : 'Planilla Resumen PST' }} - {{ $equipo->equ_codigo }}</title>
    <style>
        @page { margin: 23mm 13mm 18mm 13mm; size: letter portrait; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 8.3pt; color: #111; line-height: 1.3; }
@include('pdf.partials.membrete_css')
        .header { text-align: center; border-bottom: 2px solid #a71d2a; padding-bottom: 5px; margin-bottom: 8px; }
        .header p.inst { font-size: 7.5pt; font-weight: bold; text-transform: uppercase; color: #333; }
        .header h1 { font-size: 11.5pt; color: #111; text-transform: uppercase; margin-top: 3px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th { background: #e9ecef; color: #111; font-size: 7.9pt; padding: 3.5px 5px; border: 1px solid #333; text-align: left; }
        td { border: 1px solid #333; padding: 3.5px 5px; font-size: 7.9pt; vertical-align: top; }
        .text-center { text-align: center; }
        .fw-bold { font-weight: bold; }
        .box-area { min-height: 48px; }
        .footer { font-size: 7pt; color: #555; text-align: center; margin-top: 8px; }
    </style>
</head>
<body>
@include('pdf.partials.membrete_institucional')
@php
    $esRelleno = ($modo ?? 'blanco') === 'relleno';
    $integrantesActivos = $equipo->integrantes->where('ein_status', true)->values();
@endphp

    <div class="header">
        <p class="inst">
            República Bolivariana de Venezuela &bull; UPTP "Juan de Jesús Montilla" &bull; Coordinación del PNFI
        </p>
        @if($tipo === 'visitas')
            <h1>PROYECTO SOCIOTECNOLÓGICO — CONTROL DE VISITAS</h1>
        @else
            <h1>PLANILLA RESUMEN PST {{ ['I', 'II', 'III', 'IV'][$trayectoNum - 1] ?? 'I' }}</h1>
        @endif
    </div>

@if($tipo === 'visitas')
    <table>
        <tr>
            <td class="fw-bold" style="width: 28%;">NOMBRE DE LA COMUNIDAD:</td>
            <td>{{ $esRelleno ? ($proyecto?->comunidad?->com_nombre ?? '—') : '' }}</td>
        </tr>
        <tr>
            <td class="fw-bold">PROYECTO / EQUIPO:</td>
            <td>{{ $esRelleno ? "{$equipo->equ_codigo} — {$equipo->equ_titulo}" : '' }}</td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th style="width: 18%;" class="text-center">FECHA</th>
                <th style="width: 52%;">ASPECTOS TRATADOS</th>
                <th style="width: 30%;" class="text-center">ASISTENTES (Nombre y firmas)</th>
            </tr>
        </thead>
        <tbody>
            @php $filasVisitas = max(7, $esRelleno ? $visitas->count() : 0); @endphp
            @for($v = 0; $v < $filasVisitas; $v++)
                @php $vis = $esRelleno ? ($visitas[$v] ?? null) : null; @endphp
                <tr>
                    <td style="height: 55px;" class="text-center">
                        {{ $vis && $vis->puc_fecha_limite ? \Carbon\Carbon::parse($vis->puc_fecha_limite)->format('d/m/Y') : '' }}
                    </td>
                    <td>
                        @if($vis)
                            <strong>{{ $vis->puc_nombre }}:</strong> {{ $vis->seq_observaciones ?: 'Encuentro realizado.' }}
                        @endif
                    </td>
                    <td>&nbsp;</td>
                </tr>
            @endfor
        </tbody>
    </table>
    <div class="footer">Elaborado por: PNFI — Control de Visitas Comunitarias</div>
@else
    <div style="margin-bottom: 6px; font-size: 8.3pt;">
        <strong>Fecha:</strong> {{ $esRelleno ? now()->format('d/m/Y') : '____________________' }}
        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
        <strong>Lapso Académico:</strong> {{ $esRelleno ? ($periodo ?? '') : '____________________' }}
    </div>

    <table>
        <thead>
            <tr>
                <th class="text-center">Trayecto</th>
                <th class="text-center">Sección</th>
                <th class="text-center">Turno</th>
                @if($trayectoNum >= 3)
                    <th class="text-center">El PST es continuación del anterior</th>
                @endif
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center">{{ $esRelleno ? ($equipo->trayecto?->tra_nombre ?? "Trayecto {$trayectoNum}") : '' }}&nbsp;</td>
                <td class="text-center">{{ $esRelleno ? ($equipo->seccion?->sec_codigo ?? '') : '' }}</td>
                <td class="text-center">{{ $esRelleno ? ($equipo->seccion?->turno?->tur_nombre ?? '') : '' }}</td>
                @if($trayectoNum >= 3)
                    <td class="text-center">Si ( {{ $esRelleno && $proyecto?->pco_id_pco_previo ? 'X' : ' ' }} ) &nbsp; No ( {{ $esRelleno && !$proyecto?->pco_id_pco_previo ? 'X' : ' ' }} )</td>
                @endif
            </tr>
        </tbody>
    </table>

    <table>
        <thead>
            <tr><th colspan="6" class="text-center">Equipo de trabajo</th></tr>
            <tr>
                <th style="width: 5%;" class="text-center">Nº</th>
                <th style="width: 28%;">Estudiantes</th>
                <th style="width: 14%;" class="text-center">C.I.</th>
                <th style="width: 15%;" class="text-center">Teléfono</th>
                <th style="width: 24%;">Correo electrónico</th>
                <th style="width: 14%;" class="text-center">Firma</th>
            </tr>
        </thead>
        <tbody>
            @for($i = 0; $i < 7; $i++)
                @php $integ = $esRelleno ? ($integrantesActivos[$i] ?? null) : null; @endphp
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td>{{ $integ ? "{$integ->usuario?->usu_primer_apellido} {$integ->usuario?->usu_primer_nombre}" : '' }}&nbsp;</td>
                    <td class="text-center">{{ $integ?->usuario?->usu_cedula ?? '' }}</td>
                    <td class="text-center">{{ $integ?->usuario?->usu_telefono ?? '' }}</td>
                    <td>{{ $integ?->usuario?->usu_email ?? '' }}</td>
                    <td>&nbsp;</td>
                </tr>
            @endfor
        </tbody>
    </table>

    <table>
        <thead>
            <tr>
                <th style="width: 22%;">Participantes del PST</th>
                <th style="width: 26%;">Docente</th>
                <th style="width: 26%;">Tutor</th>
                <th style="width: 26%;">Contacto en la comunidad</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="fw-bold">Nombres y Apellido</td>
                <td>{{ $esRelleno && $docente ? "{$docente->usu_primer_nombre} {$docente->usu_primer_apellido}" : '' }}</td>
                <td>{{ $esRelleno && $tutor ? "{$tutor->usu_primer_nombre} {$tutor->usu_primer_apellido}" : '' }}</td>
                <td>{{ $esRelleno && $responsable ? "{$responsable->usu_primer_nombre} {$responsable->usu_primer_apellido}" : '' }}</td>
            </tr>
            <tr>
                <td class="fw-bold">N° de Teléfono</td>
                <td>{{ $esRelleno ? ($docente->usu_telefono ?? '') : '' }}</td>
                <td>{{ $esRelleno ? ($tutor->usu_telefono ?? '') : '' }}</td>
                <td>{{ $esRelleno ? ($responsable->usu_telefono ?? '') : '' }}</td>
            </tr>
            <tr>
                <td class="fw-bold">Correo electrónico</td>
                <td>{{ $esRelleno ? ($docente->usu_email ?? '') : '' }}</td>
                <td>{{ $esRelleno ? ($tutor->usu_email ?? '') : '' }}</td>
                <td>{{ $esRelleno ? ($responsable->usu_email ?? '') : '' }}</td>
            </tr>
        </tbody>
    </table>

    <table>
        <tr>
            <td class="box-area">
                <strong>Título del PST:</strong><br>
                {{ $esRelleno ? "{$equipo->equ_codigo} — {$equipo->equ_titulo}" : '' }}
            </td>
        </tr>
        <tr>
            <td class="box-area">
                <strong>Resumen / Presentación del PST:</strong><br>
                {{ $esRelleno ? ($proyecto?->pco_resumen ?? '') : '' }}
            </td>
        </tr>
        <tr>
            <td class="box-area">
                <strong>Metodología, Línea de Investigación y Diagnóstico:</strong><br>
                @if($esRelleno && $proyecto)
                    Línea: {{ $proyecto->pco_linea_investigacion ?? '—' }} |
                    Tipo: {{ $proyecto->pco_tipo_investigacion ?? '—' }} |
                    Enfoque: {{ $proyecto->pco_enfoque_investigacion ?? '—' }} |
                    Metodología: {{ $proyecto->pco_metodologia_investigacion ?? '—' }}
                @endif
            </td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th style="width: 24%;">Docentes Claves en la construcción del PST</th>
                <th style="width: 28%;">Unidad Curricular</th>
                <th style="width: 48%;">Aporte a la construcción del PST y generación de conocimientos</th>
            </tr>
        </thead>
        <tbody>
            @foreach($unidadesCurriculares as $uc)
                <tr>
                    <td style="height: 20px;">&nbsp;</td>
                    <td class="fw-bold">{{ $uc }}</td>
                    <td>&nbsp;</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">Coordinación del PNFI — Ficha Resumen PST {{ ['I', 'II', 'III', 'IV'][$trayectoNum - 1] ?? 'I' }}</div>
@endif
</body>
</html>
