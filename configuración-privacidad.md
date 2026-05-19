El modulo de configuración y privacidad esta super mal, se necesitan tomar acciones.

El modulo configuración y privacidad se divide en 6 apartados, cada una con sus 
propias funciones, con el proposito de hacer una plataforma robusta para los usuarios.

Todo lo que no se vea aquí no debe estar, pero por si acaso leer bien las instrucciones,
unas cosas solo se mencionan para decisiones de eliminar.

Probablemente hara falta modificar y agregar cosas faltantes.
Seguir las instruccones de lo que se pide, al pie de la letra. 
Hacer lo necesario para que todo esto funcione correctamente.

Si existen dudas en alguna parte, pausar el proceso para aclarar las cosas, y
si hay otra función de otro modulo del cual depende algo de aqui, parar el proceso
para atender la situación, es decir, si se necesita resolver otra cosa antes para poder
avanzar.

                         Modulo configuración
                                    |
____________________________________|______________________________________
 General | Privacidad | Seguridad | Notificaciones | Mis Reportes | Cuenta
         |            |           |                |              |
____________________________________________________________________________
1.General

Configuración General              
Personaliza tu experiencia en RedUT

En General ya esta esto pero se debe quitar:

Modo oscuro
Activa el tema oscuro para una mejor experiencia nocturna
(esto ya se maneja en la menu, al dar clic a un icono se cambia de tema)

Esto no quitar:
Mostrar estado en línea
Permite que otros usuarios vean cuando estás conectado
(esta opción es indispensable para la experiencia de los estudiantes)


Se requiere mover estas 3 cosas del apartado privacidad al apartado general: 

Configuración de cuenta
Opciones generales de privacidad

1.Cuenta privada - activar o no
Solo tus amigos pueden ver tus publicaciones y perfil.
Sincronizar con el filtro de inicio/publicaciones cuando un usuario da en ver solo de siguiendo, o sea, persona que sigo, se deben seguir mutuamente.
si el usuario elije cuenta privada sus publicaciones no apareceran para todo publico, y cuando vean su perfil aparecera cuenta privada, solo se ocultara información, hobies, estadisticas y publicaciones, lo demás se mostrara, lo que se extrae de su correo, nombre, username, foto, boton siguiendo, mandar mensaje y el boton de 3 puntitos para reportar o bloquear. cuando la cuenta es privada, la función de seguir automaticamente a alguien al dar clic en seguir, debe cambiar a solicitud de seguimiento.
Aprovechando este tema, agregar la opción de eliminar un seguidor de mi lista
Si alguien me sigue pero yo no lo sigo, aun que me isga no podra ver tal inforamción o publicaciones porque no somos amigos
asegúrarse de que al activar "Cuenta Privada", el backend cambie el estado de las solicitudes existentes. Si añades la opción de "Eliminar seguidor", a nivel de base de datos es tan simple como un DELETE en tu tabla pivote de seguimientos donde el following_id es el usuario actual.

2.Permitir solicitudes de mensaje
Permite que otros usuarios que no son tus amigos te envíen solicitudes de mensaje.
si se activa esto la solicitud de mensaje permitira maximo 2 mensajes.
Asegúrarse de bloquear el campo de texto en el frontend de Vue cuando el contador de mensajes sin aceptar llegue a 2, y pon un mensaje que diga: "Esperando que el usuario acepte tu solicitud".

3.Permitir etiquetado
Permite quien puede etiquetarte en publicaciones, comentarios y mensaje de chat univeritario.
solo amigos o todo mundo

                                                        |Cancelar| |Guardar|
_________________________________________________________________________________________
2.Privacidad

Mover las cosas de configuración de privacidad que aparecen al dar clic en editar perfil, y solo dejar cosas de editar perfil, las cosas de configuración de privacidad se 
manejaran en configuración apartado de privacidad. 

Mapear bien las cosas, en el apartado de privacidad del modulo configuracion:

Configuración de Privacidad
Controla que pueden ver de ti

Visibilidad del perfil
Controla qué información es visible en tu perfil público

Mostrar mi nombre completo si o no
Mostrar mi email si o no
Mostrar mi matrícula si o no
Mostrar mi teléfono si o no->eliminar este campo como información para mostrar en editar perfil, se depe pasar a cuenta.
Mostrar mi fecha de nacimiento si o no
Mostrar mi biografía si o no
Mostrar mi género si o no
Mostrar mi ubicación si o no
Mostrar mi sitio web si o no
Mostrar mi estado sentimental si o no
Mostrar mi actividad extracurricular si o no
Mostrar mis hobbies si o no

El @username, universidad, dirección académica y carrera siempre serán visibles, todo lo demás tiene opción de ocultarse en su perfil de la vista de otros, debe poder ocultar su matricula y correo, solo sera visible para los administradores y el superadministrador, ya que se necesitara de esa informacción al gestionar reportes y sanciones. el username se genera automaticamente con su matricula cuando se registra, así que podra editar su username.

                                                        |Cancelar| |Guardar|
________________________________________________________________________________________
3.Seguridad

Seguridad
Protege tu cuenta con estas opciones de seguridad

1.Cambiar contraseña

Contraseña actual
Tu contraseña actual

Nueva contraseña
Mínimo 6 caracteres

Confirmar nueva contraseña
Repite la nueva contraseña

eliminar punto 2, esto:
2.Autenticación de dos factores (2FA)
Agrega una capa extra de seguridad a tu cuenta

✕Desactivado                         Activar 2FA

esto se queda:
3.Dispositivos conectados
Administra los dispositivos donde has iniciado sesión

💻Este dispositivo Conectado actualmente       Actual

                                                        |Cancelar| |Guardar|
_________________________________________________________________________________________
4.Notificaciones

Elige cómo y cuándo recibir notificaciones

Notificaciones por email si o no
Recibe notificaciones importantes en tu correo electrónico

Recibir Notificaciones sobre:

1.Inicio de sesión en nuevo dispositivo(diferente a este).

2.Información de estado sobre un reporte que realicé. 

3.Aviso sobre una sanción recibida.

Notificaciones push(como WhatsApp, facebook, instagram) si o no
Recibe notificaciones en tiempo real en tu navegador y a tu telefono

Recibir notificaciones sobre:

1.Me gusta en mis publicaciones
Cuando alguien da me gusta a tus publicaciones

2.Comentarios
Cuando alguien comenta en tus publicaciones

3.Cuando alguien contesta mi comentario

4.Cuando alguien da me gusta a mi comentario

5.Cuando alguien me responde en el chat universitario.

6.Mensajes directos
Cuando recibes nuevos mensajes

7.Soliitud de mensaje nuevo

8.seguimiento nuevo

9.Noticias/Anuncios
Avisar de una nueva noticia o evento publicado

10.Eventos
Avisar de un nuevo evento publicado

el punto 9 y 10 se determinaran dependiendo el tipo de publicación que haga el coordinador, una noticia/anuncio o un evento.

                                                        |Cancelar| |Guardar|
_________________________________________________________________________________________
5.Mis Reportes

Cambiar nombre a Mis Reportes y Sanciones
al igual que el usuario manejara los reportes que ha realizado, tambien manejara sus
sanciones.

sera así:

Mis Reportes Envíados
Aquí puedes consultar el estado de las quejas y reportes que has enviado a los administradores de RedUT.

No tienes reportes activos o históricos.

El usuario recibia información y respuesta sobre los reportes que realiza.
________________________________________

Mis Sanciones Recibidas
Aquí puedes consultar las sanciones que has recibido por parte de la moderación de RedUT.


No tienes sancione recibidas.

Aunque en sanciones solo existen dos tipos, advertencia o suspensión temporal, entonces el suaurio solo podra ver de inmediato sus advertencias y el motivo.

                                                        |Cancelar| |Guardar|
_________________________________________________________________________________________
6.Cuenta

Quitar todo el apartado de Administra la información de tu cuenta, eso ya se maneja en editar perfiil, es información de perfil, no de cuenta.

quita lo que siempre aparece en cuenta: 
⚠️
Verifica tu correo electrónico
Tu cuenta no está verificada. Por favor verifica tu correo para acceder a todas las funciones.

Enviar email

eso nisiqueira tiene sentido, si el correo no estubiera verificado el usaurio ni hubiera podido registrarse y acceder, quitar absolutamente eso.

en cuenta se muestra esto:
Estadísticas de tu cuenta

📝
Publicaciones

👥
Amigos

📅
Miembro desde

💾
0 MB
Almacenamiento

creo que lo unico que dejaria seria miembro desde y la fecha, pero en realidad no me gusta eso, no se que poner en el apartado de cuenta,tambien quitar esto:
Descargar tus datos
Descarga una copia de toda tu información en RedUT


📥
Solicitar descarga
Te enviaremos un correo con un enlace de descarga cuando tus datos estén listos 

lo que si esta bien es esto:
Zona de peligro
Desactivar cuenta temporalmente
Tu cuenta será ocultada pero podrás reactivarla en cualquier momento

Desactivar
Eliminar cuenta permanentemente
Esta acción no se puede deshacer. Toda tu información será eliminada.

Eliminar cuenta

la cuenta solo pasara a desactivada, nada se eliminara, el admin o superadmin podra volver a activarla desde gestion de estudiantes/usaurios cuando el usuario lo solicite con pruebas por correo.

en conclusión del apartado 6.cuenta: mover "Miembro desde" a la parte superior de toda la pantalla de configuración (como un subtítulo decorativo del nombre del usuario) y elimina por completo la pestaña de "Cuenta". La Zona de peligro se puede mover perfectamente al final del apartado General o de Seguridad. Menos pestañas vacías se traducen en una app más profesional.
                                                        |Cancelar| |Guardar|