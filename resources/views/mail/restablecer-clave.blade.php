<!DOCTYPE html>
<html lang="es">
<head><meta charset="utf-8"><title>Restablece tu contraseña</title></head>
<body style="margin:0;padding:24px;background:#f4f7fb;font-family:Arial,Helvetica,sans-serif;color:#243047;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
        <tr><td align="center">
            <table role="presentation" width="560" cellspacing="0" cellpadding="0" style="max-width:560px;background:#ffffff;border-radius:12px;overflow:hidden;">
                <tr><td style="background:#142b4a;padding:20px 28px;color:#ffffff;font-size:20px;font-weight:bold;">
                    TUTORÍAS <span style="color:#65c3ed;">UAGRM</span>
                </td></tr>
                <tr><td style="padding:28px;">
                    <p style="margin:0 0 14px;font-size:16px;">Hola {{ $nombre }},</p>
                    <p style="margin:0 0 18px;line-height:1.6;">Recibimos una solicitud para restablecer la contraseña de tu cuenta.
                        Haz clic en el botón para crear una nueva:</p>
                    <p style="margin:0 0 22px;text-align:center;">
                        <a href="{{ $url }}" style="display:inline-block;background:#174ea6;color:#ffffff;text-decoration:none;font-weight:bold;padding:12px 26px;border-radius:8px;">Crear contraseña nueva</a>
                    </p>
                    <p style="margin:0 0 10px;font-size:14px;color:#52657e;line-height:1.6;">El enlace vence en {{ $minutos }} minutos y solo se puede usar una vez.</p>
                    <p style="margin:0 0 10px;font-size:14px;color:#52657e;line-height:1.6;">Si no solicitaste este cambio, ignora este correo: tu contraseña actual sigue funcionando.</p>
                    <p style="margin:18px 0 0;font-size:12px;color:#8492a6;word-break:break-all;">Si el botón no funciona, copia este enlace en tu navegador:<br>{{ $url }}</p>
                </td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>
