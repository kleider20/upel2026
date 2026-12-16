@php
    // EN: Footer text is configurable from system_settings (group "mail").
    // ES: El texto del pie es configurable desde system_settings (grupo "mail").
    $year = date('Y');
    $resolveYear = static fn (string $value): string => (string) preg_replace('/\{\{\s*(?:anio|year)\s*\}\}|©\s*\d{4}|Â©\s*\d{4}/u', '© ' . $year, $value);

    $footerText = $resolveYear((string) \App\Models\SystemSetting::get(
        'mail_footer_text',
        'Este es un mensaje automático generado por la Plataforma Académica UPEL - IMPM. Por favor, no responda directamente a este correo.',
    ));
    $footerCopyright = $resolveYear((string) \App\Models\SystemSetting::get(
        'mail_footer_copyright',
        '© ' . $year . ' UPEL - IMPM. Todos los derechos reservados.',
    ));
@endphp
<tr>
<td>
<table class="footer" align="center" width="570" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="content-cell" align="center" style="padding: 24px 32px;">
<p style="margin:0 0 8px 0; font-size:12px; line-height:1.6; color:#6B7280; text-align:center;">
{{ $footerText }}
</p>
<p style="margin:0; font-size:12px; line-height:1.6; color:#6B7280; text-align:center;">
{{ $footerCopyright }}
</p>
</td>
</tr>
</table>
</td>
</tr>
