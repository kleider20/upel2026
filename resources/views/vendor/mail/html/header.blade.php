@props(['url'])
@php
    // EN: Logos stay embedded via CID (no external dependency). Header texts/colors
    // come from system_settings (group "mail") so admins can edit them safely.
    // ES: Los logos se mantienen embebidos por CID (sin dependencia externa). Los
    // textos/colores del encabezado vienen de system_settings (grupo "mail") para
    // que el admin los edite de forma segura.
    $upelLogoExists = is_file(public_path('images/logos/upel-logo.png'));
    $impmLogoExists = is_file(public_path('images/logos/impm-logo.png'));
    $headerTitle = \App\Models\SystemSetting::get('mail_header_title', 'UPEL · IMPM');
    $headerSubtitle = \App\Models\SystemSetting::get('mail_header_subtitle', "Universidad Pedagógica Experimental Libertador\nInstituto de Mejoramiento Profesional del Magisterio");
    $headerBg = \App\Models\SystemSetting::get('mail_header_bg', '#0B2C5F');
    $headerBg = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $headerBg) === 1 ? (string) $headerBg : '#0B2C5F';
    $subtitleLines = preg_split('/\r\n|\r|\n/', (string) $headerSubtitle) ?: [];
@endphp
<tr>
<td class="header" style="background-color:{{ $headerBg }}; padding: 24px 24px 18px 24px; text-align:center; border-bottom: 4px solid #F59E0B;">
<a href="{{ $url }}" style="display:inline-block; text-decoration:none;">
<table align="center" cellpadding="0" cellspacing="0" role="presentation" style="margin:0 auto;">
<tr>
<td align="center" style="padding:0 10px; vertical-align:middle;">
<div style="width:56px; height:56px; border-radius:9999px; background:#ffffff; padding:6px; line-height:56px; text-align:center;">
@if ($upelLogoExists)
<img src="cid:upel-logo@upel-impm" alt="UPEL" width="44" height="44" style="display:block; width:44px; height:44px; max-width:44px; border:0; object-fit:contain;" />
@else
<span style="font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; font-size:12px; font-weight:800; color:#0B2C5F;">UPEL</span>
@endif
</div>
</td>
<td align="center" style="padding:0 14px; vertical-align:middle;">
<div style="font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; color:#FFFFFF; font-size:26px; font-weight:800; letter-spacing:1px; line-height:1.1;">{{ $headerTitle }}</div>
<div style="font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; color:#D7E4F5; font-size:10px; font-weight:600; letter-spacing:0.4px; line-height:1.5; margin-top:8px; text-transform:uppercase;">
@foreach ($subtitleLines as $index => $line)
    {{ $line }}@if (! $loop->last)<br>@endif
@endforeach
</div>
</td>
<td align="center" style="padding:0 10px; vertical-align:middle;">
<div style="width:56px; height:56px; border-radius:9999px; background:#ffffff; padding:6px; line-height:56px; text-align:center;">
@if ($impmLogoExists)
<img src="cid:impm-logo@upel-impm" alt="IMPM" width="44" height="44" style="display:block; width:44px; height:44px; max-width:44px; border:0; object-fit:contain;" />
@else
<span style="font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; font-size:12px; font-weight:800; color:#0B2C5F;">IMPM</span>
@endif
</div>
</td>
</tr>
</table>
</a>
</td>
</tr>
