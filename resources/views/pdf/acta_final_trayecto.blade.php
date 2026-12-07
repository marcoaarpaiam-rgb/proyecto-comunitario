<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Acta de Evaluación Socialización PST - {{ $proyecto->codigo_equipo }}</title>
    <style>
        @page { margin: 23mm 13mm 18mm 13mm; size: letter portrait; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 8.5pt; color: #111; line-height: 1.3; }
@include('pdf.partials.membrete_css')
        .header { text-align: center; border-bottom: 2px solid #a71d2a; padding-bottom: 5px; margin-bottom: 8px; }
        .header p.inst { font-size: 7.5pt; font-weight: bold; text-transform: uppercase; color: #333; line-height: 1.2; }
        .header h1 { font-size: 11.5pt; color: #111; text-transform: uppercase; margin-top: 4px; letter-spacing: 0.4px; }
        .header h2 { font-size: 10pt; color: #a71d2a; text-transform: uppercase; font-weight: bold; }
        .narrativa { text-align: justify; margin-bottom: 7px; font-size: 8.5pt; }
        .blank-line { display: inline-block; border-bottom: 1px solid #222; padding: 0 4px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 7px; }
        th { background: #e9ecef; color: #111; font-size: 8pt; padding: 3.5px 5px; border: 1px solid #333; text-align: left; }
        td { border: 1px solid #333; padding: 3px 5px; font-size: 8pt; vertical-align: middle; }
        .text-center { text-align: center; }
        .text-end { text-align: right; }
        .fw-bold { font-weight: bold; }
        .nota-legal { border: 1px solid #333; background: #f8f9fa; padding: 5px 7px; font-size: 7.6pt; text-align: justify; margin: 6px 0 10px; }
        .firmas-sellos { width: 100%; border-collapse: collapse; margin-top: 18px; }
        .firmas-sellos td { border: none; width: 50%; text-align: center; font-size: 8pt; padding-top: 22px; }
        .linea-sello { border-top: 1px solid #222; margin: 0 22px; padding-top: 3px; font-weight: bold; }
        .resumen-notas { border: 1.5px solid #a71d2a; background: #fff9f9; padding: 5px 8px; margin-bottom: 7px; font-size: 8pt; }
        .security-footer { border-top: 1px solid #ccc; padding-top: 4px; margin-top: 8px; font-size: 6.8pt; color: #555; text-align: center; }
        .hash-code { font-family: 'Courier New', monospace; font-size: 7pt; font-weight: bold; color: #111; word-break: break-all; }
    </style>
</head>
<body>
@include('pdf.partials.membrete_institucional')
@php
    $fechaCierre = $acta->fecha_cierre ? \Carbon\Carbon::parse($acta->fecha_cierre) : now();
    $ciudad = $acta->ciudad_acta ?: 'Acarigua';
    $hora = $acta->hora_acta ?: $fechaCierre->format('h:i A');
    $trayNum = (int) ($proyecto->id_trayecto ?? 1);
    $lapsoTxt = $periodo ?? (date('Y') . '-II');
    $docenteNombre = isset($docente) && $docente
        ? trim(($docente->usu_primer_nombre ?? '') . ' ' . ($docente->usu_primer_apellido ?? ''))
        : trim(($proyecto->tutor_nombre ?? '') . ' ' . ($proyecto->tutor_apellido ?? ''));
    $docenteCedula = $docente->usu_cedula ?? ($proyecto->tutor_cedula ?? '');
    $comunidadNombre = $acta->vocero_comunidad_nombre ?: ($proyecto->responsable_comunitario ?? 'Representante Comunitario');
    $comunidadCedula = $acta->vocero_comunidad_cedula ?: '';
    $juradoNombre = $acta->jurado_institucional_nombre ?: 'Representante Institucional PNFI';
    $juradoCedula = $acta->jurado_institucional_cedula ?: '';

    $resultadosInd = $acta->resultados_individuales ? json_decode($acta->resultados_individuales, true) : null;
    if (!$resultadosInd && isset($consolidado100['estudiantes'])) {
        $resultadosInd = $consolidado100['estudiantes'];
    }
    $cantEstudiantes = count($integrantes);
    $aprobadosLista = [];
    $reprobadosLista = [];
    foreach ($resultadosInd ?? [] as $ri) {
        if (!empty($ri['aprobado'])) {
            $aprobadosLista[] = $ri['nombre_completo'] . ' (V-' . $ri['cedula'] . ')';
        } else {
            $reprobadosLista[] = $ri['nombre_completo'] . ' (V-' . $ri['cedula'] . ')';
        }
    }
    $continua = $acta->continua_trayecto !== null ? (bool) $acta->continua_trayecto : ($trayNum < 4 && count($aprobadosLista) > 0);
@endphp

    <div class="header">
        <p class="inst">
            República Bolivariana de Venezuela &bull; Ministerio del Poder Popular para la Educación Universitaria, Ciencia y Tecnología<br>
            Universidad Politécnica Territorial del Estado Portuguesa "Juan de Jesús Montilla" &bull; Programa Nacional de Formación en Informática (PNFI)
        </p>
        <h1>ACTA DE EVALUACIÓN</h1>
        <h2>SOCIALIZACIÓN DEL PROYECTO SOCIO TECNOLÓGICO (PST)</h2>
    </div>

    <p class="narrativa">
        Hoy, <span class="blank-line">{{ $fechaCierre->format('d/m/Y') }}</span>, reunidos en la ciudad de
        <span class="blank-line">{{ $ciudad }}</span> a las <span class="blank-line">{{ $hora }}</span>,
        se constituyó en la comunidad <span class="blank-line">{{ $proyecto->comunidad_nombre ?? 'N/A' }}</span>
        @if(!empty($proyecto->comunidad_ubicacion)) ({{ $proyecto->comunidad_ubicacion }}) @endif.
    </p>

    <p class="narrativa">
        El jurado evaluador integrado, según la gaceta nº 39.839, resolución nº 2.593, de fecha 10 de enero de 2012, en su artículo 16,
        por las y los participantes del proceso de evaluación, como se indica en la tabla siguiente:
    </p>

    <table>
        <thead>
            <tr>
                <th style="width: 6%;" class="text-center">Nº</th>
                <th style="width: 34%;">Representantes en el Proceso de Evaluación</th>
                <th style="width: 34%;">Nombres y Apellidos</th>
                <th style="width: 14%;" class="text-center">C.I.</th>
                <th style="width: 12%;" class="text-center">Firma</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center fw-bold">1</td>
                <td>Docente de PST</td>
                <td class="fw-bold">{{ $docenteNombre ?: '—' }}</td>
                <td class="text-center">{{ $docenteCedula ?: '—' }}</td>
                <td>&nbsp;</td>
            </tr>
            <tr>
                <td class="text-center fw-bold">2</td>
                <td>Representante de la Comunidad</td>
                <td class="fw-bold">{{ $comunidadNombre ?: '—' }}</td>
                <td class="text-center">{{ $comunidadCedula ?: '—' }}</td>
                <td>&nbsp;</td>
            </tr>
            <tr>
                <td class="text-center fw-bold">3</td>
                <td>Representante Institucional</td>
                <td class="fw-bold">{{ $juradoNombre ?: '—' }}</td>
                <td class="text-center">{{ $juradoCedula ?: '—' }}</td>
                <td>&nbsp;</td>
            </tr>
        </tbody>
    </table>

    <p class="narrativa">
        Con la intención de llevar a cabo el compartir de saberes a través de la socialización del desarrollo del<br>
        <strong>PST:</strong>
        I [<strong>{{ $trayNum === 1 ? 'X' : ' ' }}</strong>] &nbsp;&nbsp;
        II [<strong>{{ $trayNum === 2 ? 'X' : ' ' }}</strong>] &nbsp;&nbsp;
        III [<strong>{{ $trayNum === 3 ? 'X' : ' ' }}</strong>] &nbsp;&nbsp;
        IV [<strong>{{ $trayNum === 4 ? 'X' : ' ' }}</strong>],
        correspondiente al lapso académico <span class="blank-line">{{ $lapsoTxt }}</span>
        (Equipo <span class="blank-line">{{ $proyecto->codigo_equipo }}</span> — Secc. {{ $proyecto->seccion_codigo ?? '—' }})
        y titulado: <span class="blank-line">{{ $proyecto->titulo_proyecto }}</span>;
        bajo la tutoría de: <span class="blank-line">{{ trim(($proyecto->tutor_nombre ?? '') . ' ' . ($proyecto->tutor_apellido ?? '')) ?: $docenteNombre }}</span>.
    </p>

    <p class="narrativa">
        Realizado dentro de los lineamientos legales establecidos en el documento conceptual del Programa Nacional de Formación en Informática (PNFI),
        la gaceta nº 39.839, resolución nº 2.593, el Consejo Directivo de la UPTP "Juan de Jesús Montilla", las normativas internas emanadas por el departamento del PNFI,
        y presentado por el equipo de trabajo conformado por la cantidad de <span class="blank-line">{{ $cantEstudiantes }}</span> estudiantes que a continuación se nombran:
    </p>

    <table>
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">Nº</th>
                <th style="width: 39%;">Nombres y Apellidos</th>
                <th style="width: 15%;" class="text-center">C.I.</th>
                <th style="width: 14%;" class="text-center">Nota 100%</th>
                <th style="width: 14%;" class="text-center">Dictamen</th>
                <th style="width: 13%;" class="text-center">Firma</th>
            </tr>
        </thead>
        <tbody>
            @for($i = 0; $i < 8; $i++)
                @php
                    $est = $integrantes[$i] ?? null;
                    $resEst = $est && $resultadosInd
                        ? collect($resultadosInd)->firstWhere('usu_id', $est->id_estudiante ?? $est->usu_id ?? null)
                        : null;
                    $notaEst = $resEst['definitiva_100'] ?? ($resEst['nota_final'] ?? null);
                    $aprobEst = $resEst['aprobado'] ?? ($acta->calificacion_definitiva_cuantitativa >= 16);
                @endphp
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td>{{ $est ? "{$est->usu_primer_apellido} {$est->usu_primer_nombre}" : '' }}</td>
                    <td class="text-center">{{ $est ? $est->usu_cedula : '' }}</td>
                    <td class="text-center fw-bold">{{ $est && $notaEst !== null ? number_format((float)$notaEst, 2) . ' / 20' : '' }}</td>
                    <td class="text-center fw-bold">{{ $est ? ($aprobEst ? 'APROBADO' : 'NO APROBADO') : '' }}</td>
                    <td>&nbsp;</td>
                </tr>
            @endfor
        </tbody>
    </table>

    <div class="text-end fw-bold" style="margin-bottom: 5px; font-size: 8.5pt;">
        Continúa… Si ( {{ $continua ? 'X' : ' ' }} ) &nbsp; No ( {{ !$continua ? 'X' : ' ' }} )
    </div>

    <table>
        <tr>
            <td rowspan="2" style="width: 22%;" class="fw-bold text-center">Título de:</td>
            <td style="width: 66%;">Técnica o Técnico Superior Universitario en Informática</td>
            <td style="width: 12%;" class="text-center fw-bold">{{ ($acta->titulo_optar ?? '') === 'TSU' || $trayNum === 2 ? 'X' : '' }}</td>
        </tr>
        <tr>
            <td>Ingeniero o Ingeniera en Informática</td>
            <td class="text-center fw-bold">{{ ($acta->titulo_optar ?? '') === 'ING' || $trayNum === 4 ? 'X' : '' }}</td>
        </tr>
        <tr>
            <td rowspan="2" class="fw-bold text-center">Certificación de:</td>
            <td>Soporte Técnico a Usuarios y Equipos</td>
            <td class="text-center fw-bold">{{ ($acta->certificacion_optar ?? '') === 'SOPORTE' || $trayNum === 1 ? 'X' : '' }}</td>
        </tr>
        <tr>
            <td>Desarrollador de Aplicaciones</td>
            <td class="text-center fw-bold">{{ ($acta->certificacion_optar ?? '') === 'DESARROLLADOR' || $trayNum === 3 ? 'X' : '' }}</td>
        </tr>
    </table>

    <div class="resumen-notas">
        <strong>Consolidación Ponderada 100% (Escala 20 pts):</strong>
        Docente 40%: <strong>{{ number_format((float)($acta->nota_docente ?? 0), 2) }}</strong> |
        Jurado/Institución 30%: <strong>{{ number_format((float)($acta->nota_jurado ?? 0), 2) }}</strong> |
        Comunidad 20%: <strong>{{ number_format((float)($acta->nota_comunidad ?? 0), 2) }}</strong> |
        Autoevaluación 10%: <strong>{{ number_format((float)($acta->nota_estudiante ?? 0), 2) }}</strong> &rarr;
        Definitiva Trayecto: <strong>{{ number_format((float)$acta->calificacion_definitiva_cuantitativa, 2) }} / 20 pts ({{ $acta->calificacion_definitiva_cualitativa }})</strong>
    </div>

    <p class="narrativa">
        Finalmente, se deja sentado que el o los estudiantes están
        <strong>APROBADO(S):</strong> <span class="blank-line">{{ !empty($aprobadosLista) ? implode('; ', $aprobadosLista) : 'Ninguno' }}</span>;
        o <strong>NO APROBADO(S):</strong> <span class="blank-line">{{ !empty($reprobadosLista) ? implode('; ', $reprobadosLista) : 'Ninguno' }}</span>;
        en la condición establecida en el artículo 19 numeral 2, de la gaceta nº 39.839, resolución nº 2.593.
    </p>

    <div class="nota-legal">
        <strong>Nota:</strong> Esta es el Acta de Evaluación de la socialización del Proyecto Socio Tecnológico. El aprobar el PST no implica que el o los
        estudiantes hayan aprobado la unidad curricular PST; se deben cumplir con las dos condiciones establecidas en el artículo 19, de la
        gaceta nº 39.839, resolución nº 2.593, para aprobar la unidad curricular PST.
    </div>

    <table class="firmas-sellos">
        <tr>
            <td>
                <div class="linea-sello">SELLO Y FIRMA DEL PNFI</div>
            </td>
            <td>
                <div class="linea-sello">SELLO Y FIRMA DE LA COMUNIDAD</div>
            </td>
        </tr>
    </table>

    <div class="security-footer">
        c/c. Equipo de Trabajo, Representantes en el Proceso de Evaluación, Tutor, Departamento de Informática.<br>
        <strong>VERIFICACIÓN DIGITAL SHA-256:</strong> <span class="hash-code">{{ $acta->hash_verificacion }}</span> &bull; {{ $urlVerificacion }}
    </div>
</body>
</html>
