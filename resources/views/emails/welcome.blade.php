@component('mail::message')
# ¡Bienvenido a RedUT, {{ $user->nombre }}! 🎉

Nos alegra tenerte en nuestra red universitaria exclusiva para estudiantes de {{ $user->universidad->nombre }}.

Ahora puedes conectar con tus compañeros, compartir experiencias y seguir creciendo académicamente.

<x-mail::button :url="config('app.frontend_url', 'http://localhost:5173')">
Ir a RedUT
</x-mail::button>

Gracias por unirte,<br>
**El equipo de RedUT**
@endcomponent
