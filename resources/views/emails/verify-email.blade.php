<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Verificación de correo - RedUT</title>
</head>
<body style="font-family: Arial, sans-serif; background: #f9f9f9; padding: 30px;">

    <table align="center" width="100%" style="max-width: 600px; background: #fff; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); padding: 20px;">
        <tr>
            <td align="center" style="padding: 20px;">
                <img src="https://th.bing.com/th/id/OIP.AWTp7GapuuJSHjvziv5iUwAAAA?w=197&h=180&c=7&r=0&o=7&dpr=1.3&pid=1.7&rm=3" alt="RedUT" style="height: 60px; margin-bottom: 20px;">
                <h2 style="color: #333;">¡Hola {{ $user->name }}!</h2>
                <p style="color: #555; font-size: 16px; line-height: 1.5;">
                    Gracias por registrarte en <strong>RedUT</strong>.  
                    Por favor haz clic en el siguiente botón para verificar tu dirección de correo electrónico:
                </p>
                <p style="margin: 30px 0;">
                    <a href="{{ $url }}" style="background: #0066cc; color: #fff; text-decoration: none; padding: 12px 25px; border-radius: 6px; font-weight: bold;">
                        Verificar mi correo
                    </a>
                </p>
                <p style="color: #999; font-size: 14px;">
                    Si no creaste una cuenta, puedes ignorar este mensaje.
                </p>
                <p style="margin-top: 40px; font-size: 14px; color: #777;">
                    Saludos,<br>El equipo de RedUT
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
