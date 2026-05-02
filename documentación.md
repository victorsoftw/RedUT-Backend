REQUERIMIENTOS FUNCIONALES
Rol: Usuario estudiante

Modulo1: Autenticación y Registró 
ID	Requerimiento	Estado	Nota(opcional)
RF-001	El sistema debe permitir registro con correo institucional
(@utdelacosta.edu.mx)	implementado	
RF-002	El sistema debe permitir continuar con Google OAuth	implementado	La opción siempre aparece tanto en la parte de login y registro, al dar clic en Google, debería poder continuar con google aunque no haya creado cuenta, siempre y cuando sea institucional
RF-003	El sistema debe generar matrícula automáticamente desde el email	implementado	
RF-004	El sistema debe validar que el usuario no esté guardado al hacer login	implementado	
RF-005	El sistema debe identificar si no se trata de un estudiante, si es un administrador	No implementado	El login no reconoce si un correo de admin esta intentado acceder para ser mandado al dashboard del admin
RF-006	El sistema debe permitir recuperación de contraseña por email	No implementado aún 	Aún no esta en función la opción de recuperación de contraseña por email, desconozco si avancé algo en esto anteriormente o si se usa 2FA
RF-007	El sistema debe implementar autenticación de dos factores (2FA)	implementado	Al iniciar sesión solo aplica para usuarios con rol Superadmin, admin y coordinadores (anunciadores), a los estudiantes no pedirá, tal vez solo cuando se detecte desde otro nuevo dispositivo o en otras cosas de seguridad
RF-008	En el momento del registro el sistema debe detectar y mostrar la información del usuario con el correo institucional ingresado, Universidad, Dirección académica, Carrera exacta(tsu o ing), Fecha de ingreso y de Salida(Graduación final),
Tipo de plan de estudios(antiguo 3 años y 8 meses o nuevo 3 años y 4 meses)	Implementado casi al 100%	Falta implementar fecha de salida y mejorar detalles a mostrar como carrera, estas reglas ya están solo falta volver a checarlas
RF-009	Al registrarse se debe enviar un correo de verificación, y después de verificar otro correo de bienvenida	implementado	
RF-010	Al registrarse el sistema no debe extraer(como la matricula) ni registrar nada del usuario aunque haya ingresado un correo institucional valido, si no hasta dar clic en el correo de verificación de registro	No implementado como se debe	Hace falta mejorar, el sistema extrae el correo y matricula cuando se da clic en registrar aunque aun no se haya dado clic en verificar en el email, esto es por seguridad de los estudiantes y protección de sus correos


Modulo2: Perfiles de Usuario
ID	Requerimiento	Estado	Nota
RF-011	El usuario debe poder editar su información personal (nombre, apellidos, bio)	implementado	No olvidar validar campos, los apellidos pueden ser opcionales como bio, el nombre obligatorio pero puede ocultarse
RF-012	El usuario debe poder subir/cambiar foto de perfil	implementado	Analizar el tamaño máximo recomendado para la foto de perfil por cuestiones de seguridad
RF-013	El usuario debe poder seleccionar estado sentimental	implementado	El usuario podrá ocultar esto
RF-014	El usuario debe poder agregar hobbies/pasatiempos	implementado	
RF-015	El usuario debe poder escoger una actividad extracurricular en la que esta	implementado	
RF-016	El usuario debe poder configurar privacidad de su nombre	implementado	
RF-017	El usuario debe poder configurar privacidad de su matricula	implementado	
RF-018	El usuario debe poder configurar privacidad de su email	implementado	
RF-019	El usuario debe poder ver el perfil de otros estudiantes	implementado	
RF-020	El sistema debe poder mostrar información académica(carrera, dirección académica, universidad)	implementado	Estos 3 campos son los únicos que siempre serán visibles, los usuarios no podrán ocultar esto
RF-021	El usuario podrá ver un botón de seguir y mandar mensaje cuando ve otros perfiles	implementado	(el botón de seguir ya funciona, el de mandar mensaje aun no porque mensajería no está listo)
RF-022	El usuario podrá ver la lista de seguidores y seguidos en su propio perfil y en el perfil de otros usuarios	implementado	(en el futuro esto lo podrá editar el usuario, ocultar en privacidad)
RF-023	El usuario debe poder ingresar y mostrar su fecha de cumpleaños	implementado	Implementado pero no se fomenta a usar esto, (esta información será importante guardar para usar en futuras funciones e implementaciones)
RF-024	El usuario de poder ingresar su número de teléfono como información para la cuenta	implementado	NO SE COMO USAR ESTO Y SI LO DEBO IMPLEMENTAR, esta información no es obligatoria pero puede ser importante por cuestiones de seguridad, por ejemplo el uso de 2FA
RF-025	El Usuario debe poder escoger y configurar privacidad en el campo género	Implementado	NO SE COMO USAR ESTO, COMO DISTINGO A MIS USUARIOS? ES OBLIGATORIO? O se debe extraer de su correo al registrarse
RF-026	El usuario debe poder buscar y seleccionar de donde es y configurar la privacidad	Implementado solo para escribir	Hace falta implementar una api de geolocalización
RF-027	El usuario debe poder agregar un link a su sitio web, portafolio, o redes sociales externas	Implementado 	
RF-028	El usuario podrá reportar un usuario cuando está viendo su perfil	No implementado	En una esquina superior de la parte de perfil debe aparecer 3 puntos que abran la opción de repotar


Modulo3: Inicio Publicaciones 
ID	Requerimiento	Estado	Nota
RF-029	El usuario debe poder crear publicaciones solo con texto(puede llevar emojis)	No implementado	El sistema solo deja hacer publicaciones si contiene imágenes, no permite publicar solo con texto como twitter
RF-030	El usuario debe poder agregar hasta 4 imágenes por publicación	implementado	Analizar el tamaño máximo permitido de las imágenes, por cuestiones de integridad
RF-031	El usuario debe poder crear publicaciones con video	No implementado(solo se pueden hacer publicaciones con imágenes por ahora)	Máximo un video y con una duración máxima de 15 segundos 
RF-032	El sistema debe limitar el texto de publicaciones a 600 caracteres o lo suficiente para tener libertad de expresión.	Implementado a 220 caracteres	modificar
RF-033	El usuario debe poder eliminar sus publicaciones	implementado	
RF-034	El usuario debe poder filtrar en feed, publicaciones de usuarios que sigue	implementado	
RF-035	El usuario debe poder filtrar en feed publicaciones por carrera	implementado	
RF-036	El usuario podrá reportar una publicación	No implementado	


Modulo4: Interacciones Sociales
ID	Requerimiento	Estado	Nota
RF-037	El usuario debe poder reaccionar a publicaciones con emojis	implementado	Aquí se maneja el poder dar like a publicaciones, esta información es útil guardar para otras funciones, como facebook
RF-038	El usuario debe poder comentar publicaciones	implementado	
RF-039	El usuario debe poder responder a comentarios (replies anidados)	implementado	
RF-040	El usuario debe poder responder a otras repuestas y mostrar quien esta respondiendo a quien	No implementado	Debe funcionar como Instagram o tiktok, 
RF-041	El usuario debe poder dar like a comentarios	Implementado	
RF-042	El usuario debe poder eliminar sus propios comentarios	Implementado	
RF-043	El usuario debe poder ver el perfil de la persona que hico la publicación, o de un comentario	Implementado	
RF-044	El usuario debe poder ver que usuarios han reaccionado a su publicación	No implementado	Debe funcionar como la lista de quien me sigue


Modulo5: Amigos
ID	Requerimiento	Estado	Nota
RF-045	El usuario debe poder seguir a otros usuarios	implementado	
RF-046	El usuario debe poder dejar de seguir a otros usuarios	implementado	
RF-047	El sistema debe marcar como "amigos" a usuarios con seguimiento mutuo	No im*plementado	Ya funciona el seguimiento mutuo, pero el sistema aun no reconoce eso para marcar como amigos, además de que no hay ninguna parte donde demuestre o marque eso, y no está terminado el módulo amigos y mensajes
RF-048	El usuario debe poder ver la lista de sus seguidores	implementado	
RF-049	El usuario debe poder ver lista de usuarios que sigue	implementado	
RF-050	El usuario debe poder ver lista de sus amigos	No implementado	La lista de amigos es con los usuarios que comparte seguimiento mutuo

RF-051	El usuario debe poder bloquear a otros usuarios	No implementado	
RF-052	El usuario podrá ver la lisa de personas bloqueadas	No implementado	
RF-053	El usuario podrá desbloquear a los usuarios que ya haya bloqueado	No implementado	
RF-054	El usuario podrá buscar a través de username para seguir	No implementado	Será una barra de búsqueda en el modulo amigos, de igual forma ya estará la barra de búsqueda en el menú de toda la plataforma que funciona en general 
RF-055	El sistema debe sugerir usuarios de la misma carrera para seguir	Implementado                        
	

Modulo6: Mensajería 
ID	Requerimiento	Estado	Nota
RF-056	El usuario debe poder enviar mensaje directo a amigos sin límite. La conversación se elimina automáticamente cuando cualquiera de los dos usuarios se gradúa (1 mes después de fecha de graduación esperada)	No implementado	Conversaciones privadas NO se preservan. Al graduarse cualquiera de los participantes, toda la conversación se elimina permanentemente
RF-057	Enviar máximo 2 mensajes a usuarios que no son amigos	No implementado	La oportunidad de 2 mensajes será solo texto y emojis, no permitirá multimedia
RF-058	El usuario tendrá la oportunidad de aceptar o no si un usuario le ha mandado los 2 mensajes de solicitud	No implementado	Si es rechazado no podrá mandar mensajes hasta que se sigan mutuamente
RF-059	El usuario podrá enviar multimedia en los mensajes, foto y vídeos 	No implementado	Solo con amigos o si acepto la solicitud de mensajes del otro usuario, mensajes de voz no disponible
RF-060	Ver lista de conversaciones activas	No implementado	
RF-061	El usuario debe poder ver historial completo de mensajes con un usuario mientras ambos estén activos. El historial se elimina cuando cualquiera se gradúa	No implementado	Historial disponible solo durante vida estudiantil de ambos participantes
RF-062	Búsqueda de mensajes: el sistema debe permitir buscar palabras clave dentro de una conversación específica o en el listado general.	No implementado	
RF-063	Eliminar mensajes enviados por mí. eliminar para todos o solo para mi	No implementado	El usuario podrá eliminar un mensaje propio para ambos si aún no lo ha visto el otro usuario, si no solo podrá eliminar para mí, los mensajes del otro usuario no se podrán eliminar
RF-064	El usuario debe poder modificar el texto de un mensaje ya enviado	No implementado	
RF-065	Eliminar conversación completa	No implementado	
RF-066	El sistema debe ser capaz de analizar y detectar mensajes y multimedia inapropiada antes de ser enviado por el usuario 	No implementado	Si eso llega a pasar debe llegar una notificación al superadmin, admins y advertencia al usuario 
RF-067	El usuario podrá reportar un mensaje	No implementado	
RF-068	Ver estado "en línea" de otros usuarios	No implementado	
RF-069	Indicadores de actividad: "escribiendo..." o “En línea” en conversaciones	No implementado	
RF-070	Mensajes no leídos por el destinatario se verán marcados con una palomita en gris, si ya lo vio será en verde, como WhatsApp	No implementado	
RF-071	El sistema debe permitir citar un mensaje específico para responderlo	No implementado	
RF-072	El usuario podrá ver un apartado donde vea las solicitudes de mensajes	No implementado	
RF-073	El usuario debe poder configurar si permite recibir mensajes privados de todos los estudiantes o solo de amigos (seguimiento mutuo)		


Modulo7: Notificaciones
ID	Requerimiento	Estado	Nota
RF-074	Recibir notificación cuando alguien me sigue	No implementado	
RF-075	Recibir notificación cuando alguien reacciona a mi publicación	No implementado	
RF-076	Recibir notificación cuando alguien comenta mi publicación	No implementado	
RF-077	Recibir notificación cuando alguien responde a mi comentario	No implementado	
RF-078	Recibir notificación cuando alguien me da like a mi comentario	No implementado	
RF-079	Recibir notificación cuando recibo un mensaje	No implementado	Cuando recibo mensaje de un amigo o con quien ya tengo una conversación, ya sea si no somos amigos pero acepte hace tiempo la solicitud de mensajes
RF-080	Recibir notificación cuando alguien me envía solicitud de mensaje	No implementado	Las solicitudes de mensajes son cuando no hay seguimiento mutuo con ese  usuario, y cuando nunca ha habido una conversación 
RF-081	Recibir notificación cuando alguien me menciona en una publicación	No implementado	
RF-082	Recibir una notificación cuando haya desbloqueado una amistad por seguimiento mutuo	No implementado	
RF-083	Recibir notificación cuando hay un nuevo evento publicado	No implementado	
RF-084	Recibir notificación cuando hay una nueva noticia/anuncio	No implementado	
RF-085	Recibir notificaciones del estado, avancé o conclusión de mi reporte 	No implementado	
RF-086	Marcar todas las notificaciones como leídas	No implementado	
RF-087	El usuario debe tener una vista donde pueda consultar el historial de todas sus notificaciones recibidas.	No implementado	
RF-088	Redirección inteligente: Al hacer clic en la notificación, el sistema debe llevar al usuario directamente al recurso relacionado (ej. si es un comentario, llevarlo al post exacto).	No implementado	
RF-089	Eliminar notificaciones individuales	No implementado	
RF-090	Ver contador de notificaciones sin leer	No implementado	
RF-091	Configurar si quiero permitir notificaciones como WhatsApp, con bloqueo, insignia o ventana	No implementado	
RF-092	Recibir notificaciones de seguridad y cuenta: cuando hay inicio de sesión en un nuevo dispositivo o un cambio de contraseña	No implementado	
RF-093	Notificaciones por Email: El sistema debe permitir el envío de correos electrónicos para eventos críticos (ej. "Tu cuenta ha sido bloqueada" o "Nuevo anuncio importante").	No implementado	Por ahora el usuario solo recibe emails al registrarse para verificar, y un email de bienvenida después de verificarse y haber sido registrado


Modulo 8: Motor de búsqueda 
ID	Requerimiento	Estado	Nota
RF-094	Buscar usuarios por username (@usuario)	No implementado	
RF-095	Buscar usuarios por matricula	No implementado	Si el usuario oculta su matrícula no podrá ser buscado  y encontrado
RF-096	Buscar publicaciones por texto/palabras clave	No implementado	
RF-097	Buscar publicaciones por hashtags	No implementado	
RF-098	Ver historial de búsquedas recientes	No implementado	
RF-099	Borrar historial de búsquedas	No implementado	
RF-100	Buscar eventos universitarios	No implementado	
RF-101	Buscar noticias/anuncios	No implementado	
RF-102	Buscar productos o servicios en Marketplace 	No implementado	


Modulo 9: Reportes
ID	Requerimiento	Estado	Nota
RF-103	Reportar una publicación por contenido inapropiado	No implementado	
RF-104	Reportar un comentario por contenido inapropiado	No implementado 	
RF-105	Reportar un usuario por comportamiento inadecuado	No implementado
	
RF-106	Reportar un mensaje en una conversación con un usuario	No implementado	
RF-107	Reportar un mensaje en el chat global, ya sea anónimo o no 	No implementado	
RF-108	Reportar un producto o servicio inapropiado en Marketplace 	No implementado	
RF-109	Seleccionar razón del reporte (lista predefinida)	No implementado	Razones de reporte sugeridas:
•	Contenido sexual/pornográfico
•	Acoso o bullying
•	Lenguaje ofensivo/groserías
•	Spam o publicidad no deseada
•	Desinformación
•	Suplantación de identidad
•	Otro (describir)
RF-110	Agregar descripción adicional al reporte	No implementado	
RF-111	Ver estado de mis reportes enviados	No implementado	
RF-112	Recibir notificación cuando se resuelve mi reporte	No implementado	


Modulo 10: Visualización de Eventos y Noticias
ID	Requerimiento	Estado	Nota
RF-113	Ver lista de eventos universitarios publicados	No implementado	
RF-114	Ver detalles de un evento (fecha, lugar, descripción)	No implementado	
RF-115	Ver lista de noticias/anuncios universitarios	No implementado	
RF-116	Ver detalle completo de una noticia/anuncio	No implementado	
RF-117	Reaccionar a noticias/anuncios(emojis)	No implementado	
RF-118	Comentar en noticias/anuncios	No implementado	
RF-119	Reaccionar a eventos(emojis)		
RF-120	Comentar en eventos		


Modulo 11: Marketplace
ID	Requerimiento	Estado	Nota
RF-121	Publicar producto/servicio para vender	No implementado	
RF-122	Subir fotos del producto o servicio (máx 4 imágenes)	No implementado	
RF-123	Establecer precio del producto o servicio	No implementado	
RF-124	Agregar descripción del producto o servicio	No implementado	Aquí en descripción puede poner “precio negociable” o agregar WhatsApp u otra red social para contacto rápido 
RF-125	Seleccionar categoría del producto o servicio	No implementado	
RF-126	Marcar producto como vendido o agotado	No implementado	
RF-127	Editar publicación de Marketplace	No implementado	
RF-128	Eliminar publicación de Marketplace	No implementado	
RF-129	Ver todos los productos publicados en Marketplace sin filtrar por seguidos, carrera o dirección académica	No implementado	no es necesario filtrar, se reconoce de donde es el producto o servicio con la información pública del usuario
RF-130	Ver mis productos publicados en Marketplace	No implementado	
RF-131	Filtrar productos por categoría	No implementado	Este filtrado si puede ser útil
RF-132	Contactar al vendedor por mensaje directo	No implementado	
RF-133	Guardar productos como favoritos	No implementado	
RF-134	Reportar producto por contenido inapropiado	No implementado	
RF-135	Usuario puede calificar al vendedor después de comprar	No implementado	
RF-136	Usuario puede ver calificación promedio del vendedor	No implementado	
RF-137	Usuario puede calificar el producto o servicio comprado	No implementado	
RF-138	Usuario puede ver calificación promedio del producto o servicio	No implementado	
RF-139	Usuario puede hacer preguntas públicas en el producto o servicio	No implementado	
RF-140	Vendedor puede responder preguntas públicas	No implementado	
RF-141	Usuario puede ver cuántas vistas tiene su producto	No implementado	Las vistas será cuando alguien da clic en la publicación, el sistema cuenta vistas automáticamente
RF-142	Usuario puede ordenar productos por: recientes, populares, precio
	No implementado	
RF-143	Sistema muestra insignias del vendedor (nuevo o confiable)	No implementado	Según la calificación que tenga el vendedor más sus productos se mostrara la insignia de confiable


Modulo12: Chat Global
ID	Requerimiento	Estado	Nota
RF-144	Ver mensajes del chat global en tiempo real. El sistema debe preservar todos los mensajes del Chat Universitario UTC desde el primer mensaje del primer día, sin límite de tiempo, para mantener la memoria histórica de la comunidad universitaria	No implementado	Sin necesidad de estar recargando, todo tiene que ser fluido como WhatsApp. Solo aplica para UTC. Otras universidades tienen límite de 48 horas 
RF-145	Enviar mensaje en chat universitario y global	No implementado	Sin necesidad de estar cargando, o recargando, todo tiene que ser fluido como WhatsApp
RF-146	Enviar 1 mensaje anónimo por día en chat universitario y 1 en global	No implementado	Los usuarios tendrán una oportunidad al día de mandar un mensaje en chat global de forma totalmente anónima 
RF-147	Reaccionar a mensajes del chat universitario y global con emojis	No implementado	
RF-148	Responder/citar mensaje específico en universitario y chat global	No implementado	
RF-149	Ver historial de mensajes del chat:
•	Chat UTC: Historial completo desde el primer mensaje
•	Chat Global: Historial completo desde el primer mensaje
•	Chat otras UTs: Solo últimas 48 horas
	No implementado	UTC y Chat Global tienen privilegio de memoria histórica infinita. Chat Global será el único lugar donde estudiantes de todo México convivirán sin barreras institucionales
RF-150	Reportar mensaje del chat global	No implementado	
RF-151	Ver contador de usuarios conectados en tiempo real	No implementado	
RF-152	El sistema de moderación deber estar bien implementado aquí 	No implementado	Se debe detectar mensajes no inapropiados antes de ser enviados por el usuario
RF-153	El sistema debe preservar todos los mensajes del Chat Global Nacional desde el primer mensaje del primer día, sin límite de tiempo, como memoria colectiva estudiantil de México		Solo aplica para UTC. Otras universidades tienen límite de 48 horas
RF-154	El sistema debe preservar todos los mensajes del Chat Global Nacional desde el primer mensaje del primer día, sin límite de tiempo, como memoria colectiva estudiantil de México		Chat Global es el único espacio donde estudiantes de todas las UTs pueden interactuar sin barreras institucionales
RF-155	El sistema debe eliminar automáticamente los mensajes de chats universitarios de otras universidades (no UTC) después de 48 horas de su creación		Comando ejecutado diariamente. Solo aplica para chats universitarios que NO sean UTC
RF-156	El sistema debe guardar el nombre y username del usuario al momento de enviar un mensaje en Chat UTC o Chat Global. Cuando el usuario se gradúe y sea eliminado, sus mensajes antiguos deben seguir mostrando su nombre original		Foto de perfil, información de carrera y acceso al perfil NO estarán disponibles. Solo nombre y username se preservan para contexto histórico
RF-157	El sistema debe mostrar un badge 'Egresado' junto al nombre de usuarios que ya se graduaron en los mensajes del Chat UTC y Chat Global		El nombre del usuario egresado NO debe ser clickeable. Debe mostrarse avatar genérico/placeholder
RF-158	El sistema debe eliminar automáticamente todas las conversaciones privadas (1 a 1) cuando cualquiera de los dos participantes cambie a estado 'egresado', con un período de gracia de 1 mes después de la fecha de graduación esperada		Comando ejecutado mensualmente. Eliminación permanente (hard delete), no recuperable. Si usuario A UTC (generación 2023) conversa con usuario B UTN(generación 2025), al graduarse A en 2027, toda la conversación se elimina para ambos


RedUT implementa una política de retención diferenciada que equilibra nostalgia comunitaria, rendimiento técnico y privacidad estudiantil. El sistema gestiona tres tipos de comunicación con estrategias distintas de persistencia.

POLÍTICA DE RETENCIÓN POR TIPO DE CHAT

CHAT UNIVERSITARIO (UTC)
Retención: INFINITA
Eliminación: NUNCA
Descripción:
•	Todos los mensajes se preservan desde el primer día
•	Memoria histórica de la comunidad universitaria
•	Usuarios egresados aparecen con su nombre/username original
•	Fotos de perfil y datos actuales solo disponibles para usuarios activos
Razón de negocio:
•	Sentido de pertenencia e identidad institucional
•	Archivo histórico de la comunidad UTC
•	Control total sobre los datos de la propia universidad
Implementación técnica:
-- NO se aplica limpieza automática
-- user_id con onDelete('set null')
-- user_nombre y user_username guardados al crear mensaje


CHAT GLOBAL (NACIONAL)
Retención: INFINITA
Eliminación: NUNCA
Descripción:
•	Espacio de convivencia entre estudiantes de todas las UTs de México
•	Rompe barreras institucionales
•	Preserva la memoria colectiva nacional
•	Mismo manejo de usuarios egresados que Chat UTC
Razón de negocio:
•	Feature diferenciador (flagship)
•	Memoria colectiva estudiantil a nivel nacional
•	Conexión intergeneracional entre estudiantes
Implementación técnica:
-- Misma estructura que Chat UTC
-- chat_type = 'global'
-- universidad_id = null

CHAT UNIVERSITARIO (OTRAS UTs)
Retención: 1 semana HORAS
Eliminación: semanal(automática)
Descripción:
•	Mensajes eliminados automáticamente después de 168 horas
•	Solo para universidades distintas a UTC
•	Chat "efímero" para otras instituciones
Razón de negocio:
•	Escalabilidad (evita crecimiento exponencial de BD)
•	UTC mantiene privilegio de historial completo
•	Otras UTs tienen funcionalidad básica

MENSAJERÍA PRIVADA (1 A 1)
Retención: HASTA GRADUACIÓN
Eliminación: 1 mes después de egresar (automática al egresar 1 de los 2)
Descripción:
•	Conversaciones privadas entre estudiantes
•	Eliminación automática cuando CUALQUIERA de los dos usuarios se gradúa
•	1 mes de gracia después de fecha de graduación esperada
Razón de negocio:
•	Auto-limpieza orgánica cada 3-4 años
•	Usuarios migran a WhatsApp/Instagram de todos modos
•	Evita crecimiento infinito de BD
•	Respeta ciclo de vida estudiantil


Ejemplo:
Estudiante A (generación 2023) ←→ Estudiante B (generación 2025)
|
|--Conversación activa: 2023-2027
|--Enero 2027: Estudiante A se gradúa (estado = 'egresado')
|--Febrero 2027: Sistema detecta egreso (1 mes después)
|--Sistema elimina: TODA la conversación + mensajes

MANEJO DE USUARIOS ELIMINADOS (EGRESADOS)
EN CHAT GLOBAL Y UNIVERSITARIO
Datos preservados:
•	Nombre completo del usuario (guardado en user_nombre)
•	Username del usuario (guardado en user_username)
•	Contenido del mensaje
•	Fecha y hora del mensaje
•	Reacciones y respuestas
Datos NO disponibles:
•	Foto de perfil
•	Acceso al perfil del usuario
•	Información de carrera/contacto
•	Estado "en línea"
Visualización en UI:
javascript
{
  "user": {
    "id": null,
    "nombre": "Juan Pérez",        //Guardado
    "username": "juanp2023",       //Guardado
    "foto": null,                  //No disponible
    "is_deleted": true             //Badge "Egresado"
  }
}
Indicador visual:
•	Badge "Egresado" junto al nombre
•	Avatar genérico/placeholder
•	Nombre no clickeable


EN MENSAJERÍA PRIVADA
Datos preservados:
•	NINGUNO - conversación completamente eliminada
Razón:
•	Mensajes privados no tienen valor histórico comunitario
•	Privacidad del egresado
•	Auto-limpieza de BD



Modulo13: Configuración y Privacidad
ID	Requerimiento	Estado	Nota
RF-159	Cambiar contraseña de la cuenta	No implementado	
RF-160	Cerrar sesión	No implementado	Lógica Auth::logout()
RF-161	Cerrar todas las sesiones activas	No implementado	Eliminar tokens
RF-162	Ver lista de dispositivos con sesión activa	No implementado	user_devices
RF-163	Desactivar mi cuenta temporalmente	No implementado	(editar cuánto tiempo después de no reactivar, eliminar completamente)
RF-164	Eliminar mi cuenta permanentemente	No implementado	
RF-165	Configurar privacidad: quién puede ver mis publicaciones(todos/amigos)	No implementado	
RF-166	Configurar si permite menciones (Sí/No)	No implementado	
RF-167	Configurar tema visual (modo claro/oscuro)	No implementado	
RF-168	Ver términos y condiciones de uso	No implementado	
RF-169	Ver política de privacidad	No implementado	


Rol: Coordinador
NO tienen acceso al panel de administración, pero tampoco a la parte de estudiante

Modulo 1: AUTENTICACIÓN Y ACCESO
ID	Requerimiento	Estado	Nota
RF-170	Iniciar sesión con credenciales de coordinador	No implementado	Serán dados de alta desde el panel de administración con su correo personal y una contraseña
RF-171	Pedir código de verificación del email que se le envía al intentar iniciar sesión	No implementado	
RF-172	Acceder al panel de coordinador	No implementado	
RF-173	Recuperar contraseña(olvide mi contraseña)	No implementado	
RF-174	Cerrar sesión	No implementado	


Modulo 2: GESTIÓN DE EVENTOS
ID	Requerimiento	Estado	Nota
RF-175	Crear nuevo evento universitario	No implementado	
RF-176	Establecer título del evento	No implementado	
RF-177	Establecer descripción completa del evento	No implementado	
RF-178	Establecer fecha y hora del evento	No implementado	Será nulo, se puede integrar en descripción
RF-179	Establecer lugar/ubicación del evento	No implementado	Será nulo, se puede integrar en descripción
RF-180	Seleccionar categoría del evento (académico, cultural, deportivo, social)	No implementado	
RF-181	Subir imágenes adicionales del evento (máx 20 img)	No implementado	
RF-182	Adjuntar pdf o archivos	No implementado	Será null(opcional)
RF-183	Publicar evento inmediatamente	No implementado	
RF-184	Editar evento publicado(solo los creados por mí)	No implementado	
RF-185	Eliminar evento publicado (solo los creados por mí)	No implementado	
RF-186	Ver lista completa de TODOS los eventos (con filtros). Solo se pueden editar/eliminar los propios	No implementado	
RF-187	Responder comentarios de los estudiantes en los eventos publicados	No implementado	
RF-188	Los estudiantes pueden reaccionar a eventos. Los estudiantes pueden dar reacciones (emojis) a los eventos publicados, similar a las publicaciones		
RF-189	Los estudiantes pueden comentar en eventos. Los estudiantes pueden dejar comentarios en los eventos publicados	No implementado	
RF-190	Ver todos los eventos (panel completo). El coordinador puede ver una lista de TODOS los eventos creados por cualquier coordinador. Solo puede editar/eliminar los propios	No implementado	
RF-191	Notificación de nuevo evento. Todos los estudiantes activos reciben una notificación automática cuando se publica un nuevo evento	No implementado	
RF-192	Filtrar eventos en el panel. El coordinador puede filtrar eventos por fecha, categoría, estado y creador	No implementado	


Modulo 3: GESTIÓN DE NOTICIAS Y ANUNCIOS
ID	Requerimiento	Estado	Nota
RF-193	Elegir categoría anuncio o noticia al crear una	No implementado	
RF-194	Establecer título de la noticia o anunció 	No implementado	
RF-195	Escribir contenido completo de la noticia o anunció 	No implementado	
RF-196	Subir imágenes a la noticia o anunció 	No implementado	
RF-197	Adjuntar pdf o archivos a la noticia o anunció 	No implementado	
RF-198	Publicar noticia o anuncio inmediatamente	No implementado	
RF-199	Editar noticia o anuncio publicada	No implementado	
RF-200	Eliminar noticia o anuncio publicada	No implementado	
RF-201	Ver lista de todas las noticias que he creado	No implementado	
RF-202	Responder comentarios de los estudiantes en las noticias o anuncios publicados 	No implementado	
RF-203	Ver todas las noticias/anuncios (panel completo)		
RF-204	Notificación automática al publicar		
RF-205	Filtrar noticias/anuncios		
RF-206	Límite imágenes según tipo		
RF-207	Prioridad anuncios urgentes		
RF-208	Límite imágenes eventos, Max 20 imágenes		


Modulo 4: ESTADÍSTICAS DE MIS PUBLICACIONES
ID	Requerimiento	Estado	Nota
RF-209	Ver resumen de mis publicaciones (total eventos + noticias)	No implementado	
RF-210	Ver total de vistas en mis eventos	No implementado	
RF-211	Ver total de vistas en mis noticias o anuncios	No implementado	
RF-212	Ver total de interacciones en los eventos 	No implementado	
RF-213	Ver total de interacciones en mis noticias o anuncios 	No implementado	
RF-214	Ver mis eventos más populares	No implementado	
RF-215	Ver mis noticias o anuncios más populares	No implementado	


Modulo: 5: PERFIL
ID	Requerimiento	Estado	Nota
RF-216	Ver mi perfil de coordinador	No implementado	
RF-217	Editar mi nombre y foto de perfil	No implementado	
RF-218	Ver historial de mis publicaciones	No implementado	
RF-219	Cambiar contraseña	No implementado	
RF-220	Ver mis notificaciones de coordinador	No implementado	


Módulo 6: SEGURIDAD Y CUENTA
ID8	Requerimiento	Estado	Nota
RF-221	Iniciar sesión con credenciales de administrador	No implementado	
RF-222	Acceder al panel de administración	No implementado	
RF-223	Cambiar mi contraseña	No implementado	
RF-224	Cerrar sesión	No implementado	
RF-225	Verificación en dos pasos: pedir código de verificación enviado al correo del administrador	No implementado	
RF-226	Recuperar contraseña en caso de haber olvidado	No implementado	


Rol: Administrador
Modulo: 1: AUTENTICACIÓN Y ACCESO
ID	Requerimiento	Estado	Nota
RF-227	Iniciar sesión con credenciales de administrador	No implementado	
RF-228	Acceder al panel de administración	No implementado	
RF-229	Cambiar mi contraseña	No implementado	
RF-230	Cerrar sesión	No implementado	
RF-231	Verificación en dos pasos: pedir código de verificación enviado al correo del administrador	No implementado	
RF-232	Recuperar contraseña en caso de haber olvidado	No implementado	


Modulo 2: MODERACIÓN DE PUBLICACIONES
ID	Requerimiento	Estado	Nota
RF-233	Ver lista de publicaciones recientes de estudiantes	No implementado	
RF-234	Buscar publicación específica por ID, contenido o autor	No implementado	
RF-235	Ver detalle completo de una publicación	No implementado	
RF-236	Ver perfil del autor de la publicación	No implementado	
RF-237	Eliminar publicación inapropiada	No implementado	
RF-238	Ocultar publicación temporalmente (sin eliminar)	No implementado	
RF-239	Restaurar publicación oculta	No implementado	
RF-240	Ver historial de publicaciones eliminadas		

Modulo 3: MODERACIÓN DE COMENTARIOS
ID	Requerimiento	Estado	Nota
RF-241	Ver lista de comentarios recientes	No implementado	
RF-242	Buscar comentario específico	No implementado	
RF-243	Ver detalle completo de un comentario	No implementado	
RF-244	Eliminar comentario inapropiado	No implementado	
RF-245	Ver historial de comentarios eliminados	No implementado	


Modulo 4: MODERACIÓN DE CHAT GLOBAL
ID	Requerimiento	Estado	Nota
RF-246	Ver mensajes del chat global en tiempo real	No implementado	
RF-247	Ver autor real de mensajes anónimos	No implementado	
RF-248	Eliminar mensaje del chat global	No implementado	
RF-249	Ver historial de mensajes eliminados del chat	No implementado	

Modulo 5: MODERACIÓN DE MARKETPLACE
ID	Requerimiento	Estado	Nota
RF-250	Ver lista de productos o servicios publicados en Marketplace	No implementado	
RF-251	Ver detalle de un producto o servicio	No implementado	
RF-252	Eliminar producto inapropiado	No implementado	
RF-253	Ver historial de productos eliminados	No implementado	

Modulo: 6: GESTIÓN DE REPORTES
ID	Requerimiento	Estado	Nota
RF-254	Ver lista de reportes pendientes	No implementado	
RF-255	Ver lista de reportes en revisión	No implementado	
RF-256	Ver lista de reportes resueltos	No implementado	
RF-257	Filtrar reportes por tipo (publicación, comentario, usuario, mensaje, producto)	No implementado	
RF-258	Filtrar reportes por razón (acoso, contenido sexual, spam, etc.)	No implementado	
RF-259	Filtrar por fecha	No implementado	
RF-260	Ver detalle de un reporte	No implementado	
RF-261	Ver contenido reportado (publicación, comentario, perfil, mensaje)	No implementado	
RF-262	Ver perfil del usuario reportado	No implementado	
RF-263	Ver que usuario que realizo el reporte 	No implementado	
RF-264	Cambiar estado del reporte a “en revisión ”	No implementado	
RF-265	Aprobar reporte y tomar acción (eliminar contenido)	No implementado	
RF-266	Rechazar reporte (marcar como no válido)	No implementado 	
RF-267	Agregar notas internas al reporte	No implementado	
RF-268	Ver historial de reportes resueltos	No implementado	


Modulo 7: GESTIÓN DE USUARIOS ESTUDIANTES
ID	Requerimiento	Estado	Nota
RF-269	Ver lista de todos los estudiantes registrados	No implementado	
RF-270	Buscar estudiante por nombre, email, username o matrícula	No implementado	
RF-271	Ver perfil completo de un estudiante	No implementado	
RF-272	Ver historial de publicaciones de un estudiante	No implementado	
RF-273	Ver historial de comentarios de un estudiante	No implementado	
RF-274	Ver historial de reportes recibidos por un estudiante	No implementado	
RF-275	Ver historial de reportes enviados por un estudiante	No implementado	


Modulo 8: GESTIÓN DE SANCIONES
ID	Requerimiento	Estado	Nota
RF-276	Enviar advertencia por mensaje privado a un estudiante 	No implementado	
RF-277	Suspender cuenta de estudiante permanentemente 	No implementado	
RF-278	Establecer duración personalizada de suspensión	No implementado	
RF-279	Reactivar cuenta suspendida de un estudiante(No importa si es antes de tiempo)	No implementado	Si se dio tiempo personalizado a la suspensión puede volverse a activar aún así
RF-280	Ver lista de usuarios suspendidos actualmente (con tiempo personalizado)	No implementado	
RF-281	Ver lista de usuarios suspendidos permanente	No implementado	
RF-282	Ver fecha de fin de suspensión de un usuario	No implementado	
RF-283	Ver razón de suspensión de un usuario	No implementado	
RF-284	Ver historial de sanciones de un usuario	No implementado 	
RF-285	Ver log de todas las sanciones aplicadas por fecha	No implementado	


Módulo 9: ESTADÍSTICAS GENERALES
ID	Requerimiento	Estado	Nota
RF-286	Ver dashboard con estadísticas generales	No implementado	
RF-287	Ver total de usuarios registrados	No implementado	
RF-288	Ver total de publicaciones creadas	No implementado	
RF-289	Ver total de comentarios creados	No implementado	
RF-290	Ver total de reportes recibidos (hoy, semana, mes)	No implementado	
RF-291	Ver gráfica de nuevos registros por día/semana/mes	No implementado	
RF-292	Ver gráfica de publicaciones por día/semana/mes	No implementado	
RF-293	Ver gráfica de reportes por categoría		
RF-294	Ver usuarios más activos (por publicaciones)		
RF-295	Ver usuarios más reportados		
RF-296	Ver publicaciones más populares		
RF-297	Ver distribución de usuarios por carrera		
RF-298	Exportar estadísticas generales en PDF		

Modulo 10: LOG DE ACTIVIDAD
ID	Requerimiento	Estado	Nota
RF-299	Ver log de actividad del sistema (logins, registros)	No implementado	
RF-300	Ver log completo de mis acciones	No implementado	
RF-301	Filtrar log por tipo de acción	No implementado	
RF-302	Filtrar log por fecha	No implementado	

Modulo 11: PERFIL
ID	Requerimiento	Estado	Nota
RF-303	Ver mi perfil de administrador	No implementado	
RF-304	Editar mi nombre y foto de perfil	No implementado	
RF-305	Ver resumen de mis acciones (total eliminaciones, suspensiones, etc.)	No implementado	



Rol: Superadministrador(Control total)
Tiene TODAS las funciones de Administrador + funciones exclusivas.
HEREDA TODOS LOS REQUERIMIENTOS DE ADMINISTRADOR

Modulo 1: GESTIÓN DE COORDINADORES
ID	Requerimiento	Estado	Nota
RF-306	Ver lista de todos los coordinadores	No implementado	
RF-307	Buscar coordinador por nombre o email	No implementado	
RF-308	Crear nuevo usuario coordinador	No implementado	
RF-309	Editar información de coordinador (nombre, email)	No implementado	
RF-310	Ver sesión activa de los coordinadores	No implementado	
RF-311	Cerrar sesión remota de cualquier coordinador	No implementado	
RF-312	Desactivar cuenta de coordinador	No implementado
	
RF-313	Reactivar cuenta de coordinador	No implementado	
RF-314	Ver estadísticas de publicaciones de u coordinador	No implementado	
RF-315	Ver log de acciones de un coordinador	No implementado	
RF-316	Ver log de acciones de todos los coordinadores	No implementado	


Modulo 2: GESTIÓN DE ADMINISTRADORES
ID	Requerimiento	Estado	Nota
RF-317	Ver lista de todos los administradores	No implementado	
RF-318	Buscar administrador por nombre o email	No implementado	
RF-319	Crear nuevo usuario administrador	No implementado	
RF-320	Editar información de administrador (nombre, email)	No implementado	
RF-321	Ver sesiones activas de todos los administradores	No implementado	
RF-322	Cerrar sesión remota de cualquier administrador	No implementado	
RF-323	Desactivar cuenta de administrador	No implementado	
RF-324	Reactivar cuenta de administrador	No implementado	
RF-325	Ver estadísticas de acciones de un administrador	No implementado	
RF-326	Ver log de acciones de un administrador	No implementado	
RF-327	Ver log de acciones de todos los administradores	No implementado	


Modulo 3: RESPALDOS Y MANTENIMIENTO
ID	Requerimiento	Estado	Nota
RF-328	Ver uso de almacenamiento del servidor	No implementado	
RF-329	Ver uso de espacio por tipo de archivo (imágenes, PDFs, etc.)	No implementado	
RF-330	Poner sistema en modo mantenimiento	No implementado	
RF-331	Sacar sistema de modo mantenimiento	No implementado	
RF-332	Personalizar mensaje de modo mantenimiento	No implementado	


Modulo 4: LOGS Y DEPURACIÓN 
ID	Requerimiento	Estado	Nota
RF-333	Ver log de errores del sistema	No implementado	
RF-334	Ver log de actividad crítica (cambios en configuración)	No implementado	
RF-335	Ver log de intentos de login fallidos	No implementado	
RF-336	Filtrar logs por nivel (error, warning, info)	No implementado	
RF-337	Filtrar logs por fecha	No implementado	
RF-338	Limpiar logs antiguos	No implementado	


Modulo 5: ESTADÍSTICAS AVANZADAS	
ID	Requerimiento	Estado	Nota
RF-339	Ver crecimiento de usuarios por mes/año	No implementado	
RF-340	Ver tasa de retención de usuarios	No implementado	
RF-341	Ver tasa de graduación (usuarios que se dieron de baja automáticamente)	No implementado	
RF-342	Ver distribución de publicaciones por carrera	No implementado	
RF-343	Ver distribución de publicaciones por dirección académica	No implementado	
RF-344	Ver carreras más activas en la plataforma	No implementado	
RF-345	Ver horarios pico de actividad (horas del día)	No implementado	
RF-346	Ver días de la semana con más actividad	No implementado	
RF-347	Ver análisis de crecimiento proyectado	No implementado	

Modulo 6: NOTIFICACIONES
ID	Requerimiento	Estado	Nota
RF-348	Recibir notificación cuando se crea cuenta admin/coordinador		
RF-349	Recibir notificación cuando se desactiva cuenta admin/coordinador		
RF-350	Recibir notificación de múltiples logins fallidos		
RF-351
	Recibir notificación cuando se bloquea IP automáticamente		
RF-352	Recibir notificación de reportes urgentes		
RF-353	Recibir notificación de suspensiones permanentes		
RF-354	Recibir notificación de errores críticos del sistema		
RF-355	Recibir notificación cuando almacenamiento >90%		
RF-356	Configurar qué notificaciones recibir		
RF-357	Enviar notificación masiva a todos los estudiantes	No implementado	
RF-358	Enviar notificación a estudiantes de carrera específica	No implementado	
RF-359	Enviar notificación a estudiantes de dirección específica	No implementado	
RF-360	Enviar notificación a estudiante en específico 		
RF-361	Ver historial de notificaciones masivas enviadas	No implementado	

Modulo 7: PERFIL Y SEGURIDAD
ID	Requerimiento	Estado	Nota
RF-362	Ver mi perfil de superadministrador	No implementado	
RF-363	Editar mi información personal(contraseña y correo)	No implementado	Ajustar reglas para máxima seguridad, asegurarse de nunca perder el acceso
RF-364	Siempre tener activado autenticación de dos factores (2FA) para mi cuenta	No implementado	Ajustar reglas para máxima seguridad, asegurarse de nunca perder el acceso
RF-365	Cerrar sesiones remotas de mi cuenta	No implementado	
RF-366	Cerrar sesión remota de cualquier usuario	No implementado	
RF-367	Bloqueo automático de IP tras 5 intentos fallidos en 10 minutos (temporal, 1 hora). El superadmin recibe notificación y puede desbloquear manualmente si fue error.	No implementado	
