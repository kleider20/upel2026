@props(['url'])
@php
    $appUrl = (string) config('app.url');
    $isLocal = str_contains($appUrl, '.test') || str_contains($appUrl, 'localhost') || str_contains($appUrl, '127.0.0.1');
    $logoSrc = function (string $file) use ($isLocal): string {
        $path = public_path('images/logos/'.$file);
        if ($isLocal && is_file($path)) {
            $type = strtolower((string) pathinfo($path, PATHINFO_EXTENSION)) === 'jpg' ? 'image/jpeg' : 'image/png';
            return 'data:'.$type.';base64,'.base64_encode((string) file_get_contents($path));
        }

        return asset('images/logos/'.$file);
    };
    $upelLogo = $logoSrc('upel-logo.png');
    $impmLogo = $logoSrc('impm-logo.png');
@endphp
<tr>
<td class="header" style="background-color:#0B2C5F; padding: 28px 24px 20px 24px; text-align:center; border-bottom: 4px solid #F59E0B;">
<a href="{{ $url }}" style="display:inline-block; text-decoration:none;">
<table align="center" cellpadding="0" cellspacing="0" role="presentation" style="margin:0 auto;">
<tr>
<td align="center" style="padding:0 10px;">
<img src="{{ $upelLogo }}" alt="UPEL" width="72" style="display:block; width:72px; max-width:72px; height:auto; border:0;" />
</td>
<td align="center" style="padding:0 14px;">
<div style="font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; color:#FFFFFF; font-size:28px; font-weight:800; letter-spacing:1px; line-height:1.1;">UPEL &middot; IMPM</div>
<div style="font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; color:#D7E4F5; font-size:11px; font-weight:600; letter-spacing:0.4px; line-height:1.5; margin-top:8px; text-transform:uppercase;">
Universidad Pedagógica Experimental Libertador<br>
Instituto de Mejoramiento Profesional del Magisterio
</div>
</td>
<td align="center" style="padding:0 10px;">
<img src="{{ $impmLogo }}" alt="IMPM" width="72" style="display:block; width:72px; max-width:72px; height:auto; border:0;" />
</td>
</tr>
</table>
</a>
</td>
</tr>
