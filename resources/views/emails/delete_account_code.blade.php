<x-mail::message>
# Hola {{ $user->nombre }},

Hemos recibido una solicitud para **eliminar permanentemente** tu cuenta en RedUT. 

Si fuiste tú, ingresa el siguiente código de seguridad en la aplicación para confirmar esta acción. **Este código es válido por 15 minutos.**

<div style="text-align: center; margin: 30px 0;">
    <span style="font-size: 32px; font-weight: bold; letter-spacing: 5px; background: #f3f4f6; padding: 10px 20px; border-radius: 8px;">{{ $code }}</span>
</div>

<x-mail::panel>
**Advertencia:** Eliminar tu cuenta es una acción **irreversible**. Perderás permanentemente todas tus publicaciones, mensajes, conexiones y datos personales.
</x-mail::panel>

Si no solicitaste eliminar tu cuenta, ignora este correo o comunícate con nosotros inmediatamente, ya que alguien podría estar intentando acceder a tu cuenta.

Saludos,<br>
El equipo de {{ config('app.name') }}
</x-mail::message>
