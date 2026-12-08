<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Constancia de Admisión {{ $admission->period_year }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #111; }
        .header { text-align: center; margin-bottom: 18px; }
        .header img { width: 72px; margin-bottom: 8px; }
        .header .line { margin: 2px 0; }
        .title { font-size: 16px; font-weight: bold; margin: 18px 0 10px; text-align: center; }
        .section { margin-top: 14px; }
        .section h3 { font-size: 12px; margin: 0 0 8px; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 4px 6px; vertical-align: top; }
        .label { font-weight: bold; width: 32%; }
        .footer { margin-top: 28px; font-size: 11px; }
        ul { margin: 8px 0 0 18px; }
    </style>
</head>
<body>
    <div class="header">
        <img src="{{ public_path('images/branding/upel-logo.png') }}" alt="UPEL">
        <div class="line">República Bolivariana de Venezuela</div>
        <div class="line">Universidad Pedagógica Experimental Libertador</div>
        <div class="line">Secretaría - Coordinación Nacional de Admisión</div>
    </div>

    <div class="title">Constancia de Admisión {{ $admission->period_year }}</div>

    <div class="section">
        <h3>Datos básicos</h3>
        <table>
            <tr><td class="label">Nacionalidad</td><td>{{ $admission->nationalityLabel() ?? $admission->nationality }}</td></tr>
            <tr><td class="label">Cédula</td><td>{{ $admission->formattedIdNumber() }}</td></tr>
            <tr><td class="label">Modo de ingreso</td><td>Admisión en línea</td></tr>
            <tr><td class="label">Tipo de aspirante</td><td>Nuevo ingreso</td></tr>
            <tr><td class="label">Sede pedagógica</td><td>{{ $campusName }}</td></tr>
            <tr><td class="label">Especialidad</td><td>{{ $admission->career?->name ?? '—' }}</td></tr>
        </table>
    </div>

    <div class="section">
        <h3>Datos personales</h3>
        <table>
            <tr><td class="label">Apellidos</td><td>{{ $admission->last_name }}</td></tr>
            <tr><td class="label">Nombres</td><td>{{ $admission->first_name }}</td></tr>
            <tr><td class="label">Estado civil</td><td>{{ $admission->maritalStatusLabel() ?? '—' }}</td></tr>
            <tr><td class="label">Sexo</td><td>{{ $admission->genderLabel() ?? '—' }}</td></tr>
        </table>
    </div>

    <div class="section">
        <p>La Universidad Pedagógica Experimental Libertador le da la bienvenida y hace constar que el(la) aspirante ha sido admitido(a) en el proceso de admisión correspondiente, quedando sujeto(a) a la consignación de los recaudos exigidos por la institución para formalizar su inscripción.</p>
    </div>

    <div class="section">
        <h3>Documentos a consignar al momento de la inscripción</h3>
        <ul>
            <li>Constancia de Admisión On-line.</li>
            <li>Título de Bachiller.</li>
            <li>Original Notas Certificadas de Bachiller.</li>
            <li>Partida de Nacimiento Original.</li>
            <li>Fotocopia ampliada de la Cédula de Identidad.</li>
            <li>1 fotografía tipo carnet.</li>
            <li>Fotocopia del Registro Único del Sistema Nacional de Ingreso de Educación Universitaria.</li>
        </ul>
    </div>

    <div class="footer">
        <p><strong>Secretaría / Coordinación Nacional de Admisión</strong></p>
        <p>Documento generado por el sistema UPEL.</p>
    </div>
</body>
</html>
