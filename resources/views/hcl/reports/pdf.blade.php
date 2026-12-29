<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('storage/' . $en->logo) }}">
    <title>Informe Neumológico - {{ $en->nombre_comercial }}</title>
    <style>
        /* Estilos generales compatibles con DOMPDF */
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 0;
            color: #333;
            line-height: 1.2;
            font-size: 12px;
        }

        /* Encabezado profesional - compatible */
        .header {
            background-color: #f8f9fa;
            padding: 12px 15px;
            border-bottom: 2px solid #007bff;
            margin-bottom: 10px;
        }

        .header-content {
            display: table;
            width: 100%;
        }

        .logo-section {
            display: table-cell;
            width: 70%;
            vertical-align: top;
        }

        .clinic-name {
            font-size: 18px;
            font-weight: bold;
            color: #0056b3;
            margin: 0 0 3px 0;
        }

        .clinic-slogan {
            font-size: 11px;
            color: #6c757d;
            margin: 0 0 5px 0;
            font-style: italic;
        }

        .doctor-info {
            font-size: 11px;
            margin: 0;
        }

        .doctor-credentials {
            font-size: 10px;
            margin: 2px 0;
        }

        .clinic-address {
            font-size: 10px;
            margin: 2px 0 0 0;
        }

        .patient-info-section {
            display: table-cell;
            width: 30%;
            text-align: right;
            border-left: 1px solid #dee2e6;
            padding-left: 12px;
            vertical-align: top;
        }

        .document-title {
            font-size: 16px;
            font-weight: bold;
            color: #343a40;
            margin: 0 0 8px 0;
        }

        /* Información del paciente */
        .patient-info {
            background-color: #f8f9fa;
            padding: 10px 12px;
            margin-bottom: 12px;
            border-left: 4px solid #007bff;
        }

        .patient-details {
            display: table;
            width: 100%;
        }

        .patient-field {
            display: table-cell;
            padding-right: 15px;
        }

        .patient-field strong {
            color: #495057;
        }

        /* Secciones de contenido */
        .content-section {
            margin-bottom: 10px;
            page-break-inside: avoid;
        }

        .section-title {
            font-size: 13px;
            font-weight: bold;
            color: #0056b3;
            padding-bottom: 3px;
            border-bottom: 1px solid #dee2e6;
            margin-bottom: 5px;
        }

        .section-content {
            padding: 0 5px;
            text-align: justify;
        }

        .section-content p {
            margin: 2px 0;
            font-size: 12px;
            line-height: 1.3;
        }

        /* Secciones específicas para el nuevo formato */
        .diagnosis-section {
            background-color: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 8px 10px;
            margin: 8px 0;
        }

        .treatment-section {
            background-color: #d1ecf1;
            border-left: 4px solid #17a2b8;
            padding: 8px 10px;
            margin: 8px 0;
        }

        /* Eliminar espacios entre secciones */
        .content-section+.content-section {
            margin-top: -5px;
        }

        /* Pie de página */
        .footer {
            position: fixed;
            bottom: 0;
            width: 100%;
            background-color: #f8f9fa;
            padding: 6px 0;
            border-top: 2px solid #007bff;
            font-size: 10px;
        }

        .footer-content {
            display: table;
            width: 100%;
            padding: 0 15px;
        }

        .footer-clinic {
            display: table-cell;
            font-weight: bold;
            color: #0056b3;
            width: 50%;
        }

        .footer-contact {
            display: table-cell;
            color: #6c757d;
            text-align: right;
            width: 50%;
        }

        /* Utilidades */
        .signature-area {
            margin-top: 25px;
            text-align: center;
        }

        .signature-line {
            width: 60%;
            border-top: 1px solid #333;
            margin: 0 auto 3px;
        }

        .doctor-signature {
            font-size: 11px;
            margin-top: 0;
            line-height: 1.1;
        }

        /* Reducir espacios en elementos específicos */
        h3 {
            margin: 8px 0 5px 0;
        }

        p {
            margin: 3px 0;
        }

        br {
            line-height: 0.8;
        }

        /* Compatibilidad extra para DOMPDF */
        .page-break {
            page-break-before: always;
        }

        .no-break {
            page-break-inside: avoid;
        }
    </style>
</head>
<body>
    <!-- Encabezado -->
    <div class="header">
        <div class="header-content">
            <div class="logo-section">
                <h1 class="clinic-name">{{ $en->nombre_comercial }}</h1>
                <p class="clinic-slogan">{{ $en->slogan }}</p>
                <p class="doctor-info"><strong>{{ !empty($us->name) ? $us->name : $en->representante_legal }} -
                        {{ !empty($us->specialty_name) ? $us->specialty_name : 'Médico Neumólogo' }}</strong></p>
                <p class="doctor-credentials">CMP: {{ !empty($us->cmp) ? $us->cmp : '__________' }} | RNE:
                    {{ !empty($us->rne) ? $us->rne : '__________' }}</p>
                <p class="clinic-address">Dirección: {{ $en->direccion }}, {{ $en->ubigeo }}</p>
            </div>
            <div class="patient-info-section">
                <h2 class="document-title">INFORME MÉDICO</h2>
                <p><strong>Fecha:</strong> {{ date('d/m/Y', strtotime($rp->created_at)) }}</p>
            </div>
        </div>
    </div>
    <!-- Información del paciente -->
    <div class="patient-info">
        <div class="patient-details">
            <div class="patient-field"><strong>DNI:</strong> {{ $hc[0]->dni }}</div>
            <div class="patient-field"><strong>Paciente:</strong> {{ $hc[0]->nombres }}</div>
            <div class="patient-field"><strong>Edad:</strong> {{ $hc[0]->age }} años</div>
        </div>
    </div>
    <!-- Contenido principal -->
    <div class="content">
        <!-- Antecedentes -->
        <div class="content-section">
            <h3 class="section-title">ANTECEDENTES</h3>
            <div class="section-content">
                <p>{!! $rp->antecedentes !!}</p>
            </div>
        </div>
        <!-- Historial de enfermedad -->
        <div class="content-section">
            <h3 class="section-title">HISTORIAL DE ENFERMEDAD</h3>
            <div class="section-content">
                <p>{!! $rp->historial_enfermedad !!}</p>
            </div>
        </div>
        <!-- Examen físico -->
        <div class="content-section">
            <h3 class="section-title">EXAMEN FÍSICO</h3>
            <div class="section-content">
                <p>{!! $rp->examen_fisico !!}</p>
            </div>
        </div>
        <!-- Exámenes complementarios -->
        <div class="content-section">
            <h3 class="section-title">EXÁMENES COMPLEMENTARIOS</h3>
            <div class="section-content">
                <p>{!! $rp->examen_complementario !!}</p>
            </div>
        </div>
        <!-- Diagnóstico -->
        <div class="content-section diagnosis-section no-break">
            <h3 class="section-title">DIAGNÓSTICO</h3>
            <div class="section-content">
                <p><strong>{{ implode(' / ',array_map(function ($d) {return $d->diagnostic;}, $dx)) }}</strong></p>
            </div>
        </div>
        <!-- Tratamiento -->
        <div class="content-section treatment-section no-break">
            <h3 class="section-title">TRATAMIENTO</h3>
            <div class="section-content">
                <p>{!! $rp->tratamiento !!}</p>
            </div>
        </div>
        <!-- Sugerencia -->
        <div class="content-section treatment-section no-break">
            <h3 class="section-title">SUGERENCIAS</h3>
            <div class="section-content">
                <p>{!! $rp->sugerencia !!}</p>
            </div>
        </div>
        <!-- Firma y Sello -->
        <div class="signature-area no-break" style="margin-top: 30px; text-align: center;">
            @if (!empty($withSignature) && !empty($signatureBase64))
                <div style="margin-bottom: -15px;">
                    <img src="{{ $signatureBase64 }}" style="max-height: 75px; max-width: 220px;" alt="Firma Digital">
                </div>
            @else
                <div style="height: 50px;"></div>
            @endif
            <div class="signature-line" style="width: 240px; border-top: 1px solid #333; margin: 0 auto 4px;"></div>
            <div class="doctor-signature" style="font-size: 11px; line-height: 1.2;">
                <strong>Dr(a). {{ !empty($us->name) ? $us->name : $en->representante_legal }}</strong><br>
                <span>{{ !empty($us->specialty_name) ? $us->specialty_name : 'Médico Neumólogo' }}</span><br>
                <span>CMP: {{ !empty($us->cmp) ? $us->cmp : '__________' }} &nbsp;|&nbsp; RNE:
                    {{ !empty($us->rne) ? $us->rne : '__________' }}</span>
            </div>
        </div>
    </div>
    <!-- Pie de página -->
    <div class="footer">
        <div class="footer-content">
            <div class="footer-clinic">Clínica Rodriguez y Especialistas II</div>
            <div class="footer-contact">Atención de lunes a sábado | Tel: {{ $en->telefono }}</div>
        </div>
    </div>
</body>
</html>
