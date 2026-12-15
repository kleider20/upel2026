<x-mail::message>
# Actualización de tu trámite

Hola **{{ $procedure->student->name }}**:

Tu solicitud **{{ $procedure->tracking_code }}** ({{ $procedure->typeLabel() }}) pasó de
**{{ $previousStatus->label() }}** a **{{ $procedure->statusLabel() }}**.

@if ($note)
<x-mail::panel>
**Observación de Control de Estudios:**<br>
{{ $note }}
</x-mail::panel>
@endif

@if ($procedure->hasResponseDocument())
Ya está disponible el documento oficial emitido por Control de Estudios. Puedes descargarlo
desde tu portal estudiantil, en la sección **Mis Trámites**.
@endif

<x-mail::button :url="$proceduresUrl">
Ver mis trámites
</x-mail::button>

Gracias,<br>
{{ config('app.name') }}
</x-mail::message>
