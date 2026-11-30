<x-mail::message>
# Acceso restablecido

Hola **{{ $user->name }}**:

Restablecimos la contraseña de tu cuenta institucional porque habías olvidado el acceso o tu cuenta estaba bloqueada.

**Correo de acceso:** {{ $user->email }}<br>
**Contraseña temporal:** {{ $password }}

Ingresa con estas credenciales y **define una contraseña personal nueva** cuando el sistema te lo pida. La contraseña temporal dejará de servir en ese momento.

<x-mail::button :url="route('login')">
Ingresar al campus
</x-mail::button>

Si no solicitaste este cambio, contacta al administrador de tu núcleo académico.

Gracias,<br>
{{ config('app.name') }}
</x-mail::message>
