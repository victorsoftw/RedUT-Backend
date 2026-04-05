<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Verifica tu correo - RedUT</title>
</head>
<body style="font-family: Arial, sans-serif; background: #f9f9f9; padding: 30px;">
    <table align="center" width="100%" style="max-width: 600px; background: #fff; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); padding: 20px;">
        <tr>
            <td align="center" style="padding: 20px;">
                <h2 style="color: #333;">¡Hola {{ $nombre }}!</h2>
                <p style="color: #555; font-size: 16px; line-height: 1.5;">
                    Estás a un paso de unirte a <strong>RedUT</strong>. Para continuar con la creación de tu cuenta, por favor verifica tu dirección de correo electrónico institucional haciendo clic en el siguiente botón:
                </p>
                <p style="margin: 30px 0;">
                    <a href="{{ $link }}" style="background: #0066cc; color: #fff; text-decoration: none; padding: 12px 25px; border-radius: 6px; font-weight: bold;">
                        Verificar mi registro
                    </a>
                </p>
                
                @if(isset($preview) && array_filter($preview))
                <div style="background: #f0f8ff; padding: 15px; border-radius: 6px; margin: 20px 0; text-align: left;">
                    <h3 style="margin-top: 0; color: #333; font-size: 15px;">Información detectada:</h3>
                    <ul style="color: #555; font-size: 14px; padding-left: 20px; list-style-type: none;">
                        @if($preview['carrera'] ?? false)<li><strong>Carrera:</strong> {{ $preview['carrera'] }}</li>@endif
                        @if($preview['nivel'] ?? false)<li><strong>Nivel:</strong> {{ $preview['nivel'] }}</li>@endif
                        @if($preview['graduacion'] ?? false)<li><strong>Graduación esperada:</strong> {{ $preview['graduacion'] }}</li>@endif
                    </ul>
                </div>
                @endif
                
                <p style="color: #999; font-size: 14px;">
                    Si no solicitaste unirte a RedUT, puedes ignorar este mensaje.
                </p>
                <p style="margin-top: 40px; font-size: 14px; color: #777;">
                    Saludos,<br>El equipo de RedUT
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
