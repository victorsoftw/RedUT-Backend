<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Código de verificación - RedUT Admin</title>
</head>
<body style="font-family: Arial, sans-serif; background: #f9f9f9; padding: 30px;">

    <table align="center" width="100%" style="max-width: 600px; background: #fff; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); padding: 20px;">
        <tr>
            <td align="center" style="padding: 20px;">
                <img src="https://th.bing.com/th/id/OIP.AWTp7GapuuJSHjvziv5iUwAAAA?w=197&h=180&c=7&r=0&o=7&dpr=1.3&pid=1.7&rm=3" alt="RedUT" style="height: 60px; margin-bottom: 20px;">
                <h2 style="color: #333;">¡Acceso de Administrador!</h2>
                <p style="color: #555; font-size: 16px; line-height: 1.5;">
                    Se ha detectado un intento de inicio de sesión en la sección de <strong>Administración de RedUT</strong>.
                </p>
                <p style="margin: 20px 0; font-size: 18px; font-weight: bold; letter-spacing: 2px; color: #0066cc;">
                    Tu código de verificación es:
                </p>
                <p style="font-size: 26px; font-weight: bold; background: #f0f0f0; display: inline-block; padding: 12px 20px; border-radius: 6px; color: #333;">
                    {{ $code }}
                </p>
                <p style="color: #999; font-size: 14px; margin-top: 30px;">
                    Si no intentaste acceder, por favor ignora este mensaje.
                </p>
                <p style="margin-top: 40px; font-size: 14px; color: #777;">
                    Saludos,<br>El equipo de RedUT
                </p>
            </td>
        </tr>
    </table>

</body>
</html>
