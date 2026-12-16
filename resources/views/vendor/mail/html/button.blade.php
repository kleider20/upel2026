@props([
    'url',
    'color' => 'primary',
    'align' => 'center',
])
@php
    $buttonColor = (string) \App\Models\SystemSetting::get('mail_button_color', '#0B2C5F');
    $buttonColor = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $buttonColor) === 1 ? (string) $buttonColor : '#0B2C5F';
    $buttonStyle = $color === 'primary'
        ? "background-color:{$buttonColor}; border-color:{$buttonColor}; color:#ffffff;"
        : '';
@endphp
<table class="action" align="{{ $align }}" width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td align="{{ $align }}">
<table width="100%" border="0" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td align="{{ $align }}">
<table border="0" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td>
<a href="{{ $url }}" class="button button-{{ $color }}" target="_blank" rel="noopener" style="{{ $buttonStyle }}">{!! $slot !!}</a>
</td>
</tr>
</table>
</td>
</tr>
</table>
</td>
</tr>
</table>
