<x-mail::layout>
    {{-- Header --}}
    <x-slot:header>
        <x-mail::header :url="config('app.url')">
            UPEL · IMPM
        </x-mail::header>
    </x-slot:header>

    {{-- Body --}}
    {{ $slot }}

    {{-- Subcopy --}}
    @isset($subcopy)
        <x-slot:subcopy>
            <x-mail::subcopy>
                {{ $subcopy }}
            </x-mail::subcopy>
        </x-slot:subcopy>
    @endisset

    {{-- Footer --}}
    <x-slot:footer>
        <x-mail::footer>
            Este es un mensaje automático generado por la Plataforma Académica UPEL · IMPM. Por favor, no responda directamente a este correo.
            © {{ date('Y') }} UPEL · IMPM. Todos los derechos reservados.
        </x-mail::footer>
    </x-slot:footer>
</x-mail::layout>
