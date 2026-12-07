@php
    $cintilloPath = public_path('images/cintillo_uptp.png');
    if (!file_exists($cintilloPath)) {
        $cintilloPath = public_path('images/cintillo_carta.png');
    }
    $cintilloBase64 = file_exists($cintilloPath) ? base64_encode(file_get_contents($cintilloPath)) : null;

    $logoPiePath = public_path('images/images.png');
    $logoPieBase64 = file_exists($logoPiePath) ? base64_encode(file_get_contents($logoPiePath)) : null;
@endphp

<div class="header-fixed">
    @if($cintilloBase64)
        <img src="data:image/png;base64,{{ $cintilloBase64 }}" class="cintillo-img" alt="Cintillo Oficial UPTP Juan de Jesús Montilla">
    @endif
    <div class="linea-doble-header">
        <div class="linea-negra"></div>
        <div class="linea-roja"></div>
    </div>
</div>

<div class="footer-fixed">
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="width: 34px; vertical-align: middle; text-align: left;">
                @if($logoPieBase64)
                    <img src="data:image/png;base64,{{ $logoPieBase64 }}" class="footer-logo-img" alt="Logo UPTP">
                @endif
            </td>
            <td class="footer-inst-text" style="vertical-align: middle;">
                <div><strong>Universidad Politécnica Territorial de Portuguesa «Juan de Jesús Montilla»</strong> &bull; PNFI Sede Acarigua</div>
                <div>Av. Circunvalación Sur con Av. Las Lágrimas, Acarigua, Edo. Portuguesa &bull; SISCON-PST</div>
                <div class="footer-inst-motto">«Educación Universitaria para el Desarrollo Sociocomunitario y la Soberanía Tecnológica Popular»</div>
            </td>
            <td style="width: 34px; vertical-align: middle; text-align: right;">
                @if($logoPieBase64)
                    <img src="data:image/png;base64,{{ $logoPieBase64 }}" class="footer-logo-img" style="margin-left: auto;" alt="Logo PNFI">
                @endif
            </td>
        </tr>
    </table>
</div>
