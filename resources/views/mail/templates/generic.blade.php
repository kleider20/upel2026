<x-mail::message>
# {{ $title }}

{!! nl2br($body) !!}

@if (! empty($buttonText) && ! empty($buttonUrl))
<x-mail::button :url="$buttonUrl">
{{ $buttonText }}
</x-mail::button>
@endif

@if (! empty($subcopy))
<x-mail::subcopy>
{!! nl2br($subcopy) !!}
</x-mail::subcopy>
@endif

</x-mail::message>
