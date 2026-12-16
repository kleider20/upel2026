<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1f2937; margin: 28px 34px; }
        .header { border-bottom: 3px solid #0B2C5F; padding-bottom: 10px; margin-bottom: 18px; }
        .logos { width: 100%; }
        .logos td { vertical-align: middle; }
        .title { text-align: center; color: #0B2C5F; }
        .title h1 { margin: 0; font-size: 14px; letter-spacing: 0.5px; }
        .title p { margin: 3px 0; font-size: 9px; color: #475569; text-transform: uppercase; }
        .doc-title { text-align: center; margin: 18px 0 14px; }
        .doc-title h2 { margin: 0; font-size: 18px; color: #0B2C5F; }
        .doc-title p { margin: 6px 0 0; font-size: 10px; color: #64748b; }
        .body { line-height: 1.7; text-align: justify; margin-top: 18px; }
        .box { border: 1px solid #dbe3ef; background: #f8fafc; padding: 10px 12px; margin-top: 14px; }
        .meta td { padding: 3px 6px 3px 0; vertical-align: top; }
        .signature-wrap { margin-top: 45px; width: 100%; }
        .signature-cell { width: 55%; text-align: center; vertical-align: bottom; }
        .qr-cell { width: 45%; text-align: center; vertical-align: bottom; }
        .signature-area { position: relative; height: 120px; margin-bottom: 4px; }
        .signature-img { position: absolute; left: 50%; margin-left: -110px; bottom: 10px; width: 220px; z-index: 2; }
        .seal-img { position: absolute; left: 50%; margin-left: 10px; bottom: 0; width: 120px; opacity: 0.85; z-index: 1; }
        .line { border-top: 1px solid #334155; margin: 0 40px 4px; }
        .small { font-size: 9px; color: #64748b; }
        .footer { margin-top: 18px; border-top: 1px solid #dbe3ef; padding-top: 8px; font-size: 9px; color: #475569; }
    </style>
</head>
<body>
    <table class="logos header" width="100%">
        <tr>
            <td width="90">
                @if($upelLogoDataUri)
                    <img src="{{ $upelLogoDataUri }}" alt="UPEL" style="width:72px;height:72px;">
                @endif
            </td>
            <td class="title">
                <h1>Universidad Pedagógica Experimental Libertador</h1>
                <p>Instituto de Mejoramiento Profesional del Magisterio</p>
                <p>Decanato / Coordinación de Control de Estudios{{ $campus?->name ? ' · '.$campus->name : '' }}</p>
            </td>
            <td width="90" align="right">
                @if($impmLogoDataUri)
                    <img src="{{ $impmLogoDataUri }}" alt="IMPM" style="width:72px;height:72px;">
                @endif
            </td>
        </tr>
    </table>

    <div class="doc-title">
        <h2>{{ strtoupper($procedure->typeLabel()) }}</h2>
        <p>Código de trámite: {{ $procedure->tracking_code }} · Código de verificación: {{ $verificationCode }}</p>
    </div>

    <div class="body">
        @php
            $studentName = $student?->name ?? 'N/A';
            $identity = $profile?->identity_document ?? $admission?->formattedIdNumber() ?? 'N/A';
            $careerName = $career?->name ?? 'N/A';
            $campusName = $campus?->name ?? 'N/A';
        @endphp

        @if($procedure->type === 'constancia_estudios')
            Quien suscribe, en nombre de la Coordinación de Control de Estudios de la Universidad Pedagógica Experimental Libertador (UPEL), hace constar que el(la) ciudadano(a) <strong>{{ $studentName }}</strong>, titular de la cédula de identidad <strong>{{ $identity }}</strong>, se encuentra inscrito(a) como estudiante activo(a) en la carrera <strong>{{ $careerName }}</strong>, en el núcleo/extensión <strong>{{ $campusName }}</strong>.
        @elseif($procedure->type === 'constancia_notas')
            Quien suscribe, en nombre de la Coordinación de Control de Estudios de la Universidad Pedagógica Experimental Libertador (UPEL), hace constar que el(la) ciudadano(a) <strong>{{ $studentName }}</strong>, titular de la cédula de identidad <strong>{{ $identity }}</strong>, cursa o ha cursado estudios en la carrera <strong>{{ $careerName }}</strong>, en el núcleo/extensión <strong>{{ $campusName }}</strong>, conforme a los registros académicos institucionales.
        @elseif($procedure->type === 'solvencia_administrativa')
            Quien suscribe, en nombre de la Coordinación de Control de Estudios de la Universidad Pedagógica Experimental Libertador (UPEL), hace constar que el(la) ciudadano(a) <strong>{{ $studentName }}</strong>, titular de la cédula de identidad <strong>{{ $identity }}</strong>, estudiante de la carrera <strong>{{ $careerName }}</strong> en el núcleo/extensión <strong>{{ $campusName }}</strong>, se encuentra administrativamente solvente a la fecha de emisión del presente documento.
        @else
            Quien suscribe, en nombre de la Coordinación de Control de Estudios de la Universidad Pedagógica Experimental Libertador (UPEL), hace constar que la solicitud de trámite <strong>{{ $procedure->typeLabel() }}</strong> presentada por el(la) ciudadano(a) <strong>{{ $studentName }}</strong>, titular de la cédula de identidad <strong>{{ $identity }}</strong>, de la carrera <strong>{{ $careerName }}</strong> ({{ $campusName }}), ha sido revisada y resuelta oficialmente por esta instancia.
        @endif

        <p style="margin-top:14px;">Constancia que se expide a solicitud de la parte interesada, en fecha {{ $issuedAt->format('d/m/Y') }}.</p>
    </div>

    <div class="box">
        <table class="meta" width="100%">
            <tr><td><strong>Estudiante:</strong></td><td>{{ $studentName }}</td></tr>
            <tr><td><strong>Cédula:</strong></td><td>{{ $identity }}</td></tr>
            <tr><td><strong>Carrera:</strong></td><td>{{ $careerName }}</td></tr>
            <tr><td><strong>Núcleo:</strong></td><td>{{ $campusName }}</td></tr>
            <tr><td><strong>Tipo de trámite:</strong></td><td>{{ $procedure->typeLabel() }}</td></tr>
        </table>
    </div>

    <table class="signature-wrap">
        <tr>
            <td class="signature-cell">
                <div class="signature-area">
                    @if($signatureDataUri)
                        <img src="{{ $signatureDataUri }}" class="signature-img" alt="Firma">
                    @endif
                    @if($sealDataUri)
                        <img src="{{ $sealDataUri }}" class="seal-img" alt="Sello">
                    @endif
                </div>
                <div class="line"></div>
                <div><strong>{{ $signer->name }}</strong></div>
                <div class="small">Decanato / Autoridad competente</div>
                <div class="small">Firmado electrónicamente</div>
            </td>
            <td class="qr-cell">
                @if($qrDataUri)
                    <img src="{{ $qrDataUri }}" alt="QR de verificación" style="width:110px;height:110px;">
                @endif
                <div class="small" style="margin-top:6px;">Verificación electrónica</div>
                <div class="small">Código: {{ $verificationCode }}</div>
            </td>
        </tr>
    </table>

    <div class="footer">
        <div><strong>Verificar en:</strong> {{ $verifyUrl }}</div>
        <div><strong>Huella SHA-256:</strong> {{ substr($procedure->document_hash ?? '', 0, 24) }}{{ $procedure->document_hash ? '…' : 'Se generará al emitir el documento.' }}</div>
        <div><strong>Emitido:</strong> {{ $issuedAt->format('d/m/Y h:i A') }}</div>
    </div>
</body>
</html>
