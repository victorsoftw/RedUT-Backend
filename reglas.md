En este documento explicare la lógica de RedUT.

La plataforma cuenta con varias reglas, son reglas implementadas para una organización óptima y asegurar la comodidad de los usuarios.

1). Autenticación
Para empezar analicemos lo más importante en lo cual todo gira alrededor, el correo institucional de los estudiantes es simplemente tan sencillo que es una maravilla, no se complica y es optima para hacer posible la red social exclusiva.

Formato alxx-xxx-xxxx@utdelacosta.edu.mx
Ejemplo: al05-023-0323@utdelacosta.edu.mx

Se divide en 3 grupos de caracteres separados por un “-“ y al final va el dominio de la universidad “@utdelacosta.edu.mx”, en el futuro será muy fácil aceptar estudiantes oficiales de otras universidades con solo tener el dominio de la UT a la que pertenecen, aunque faltaría revisar el formato de los correos institucionales de las otras universidades UT.

Ahora desglosemos, en el primer grupo de caracteres “al” significa alumno, es algo que todos los correos institucionales llevan, 05 es el numero de carrera a la que pertenece, esto fue fácil de descubrir, use Gmail con mi correo institucional para descubrir varia formación, existen 9 carreras, cada una con su número: 

01-Administración                                                                 
02-Agrobiotecnología                                                                      
03-Mercadotecnia                                                                          
04-Procesos Alimentarios                                                                  
05-Desarrollo de software 
06-Acuicultura                                                                       
07-Turismo                                                       
08-Gastronomía                                                          
09-Contaduria
(estos nombres no son el nombre especifico de la carrera porque se dividen en tsu e ing o  tsu y lic, estos nombres solo se usan para referirse en general a la carrera, recordar este dato para la regla de negocio 2:Orden Jerárquico)

El segundo grupo de caracteres puede sonar algo irrelevante por ahora, tal vez sea útil y se me ocurra usarlo después para algo, pero 023 solo significa que fui el número 23 en inscribirme a la carrera en el año que me inscribí.
Todos los estudiantes ingresan oficialmente como estudiantes alrededor del 1 de septiembre de cada año, a veces el 2 o 3, pero no hay problema.

El tercer grupo de caracteres es muy importante para el sistema, en el correo de ejemplo es 0323, lo que esto significa es, los primeros 2 dígitos 03 no significan nada, todos los correos lo llevan por defecto así como “al”, lo importante esta en el tercer y cuarto digito “23”, ese es el año en que ingresé, 2023, así que ya con esto se ha recolectado información clave de mí.

Me inscribí a la carrera 05(TI-Tecnologías de la información) siendo el numero 23(esto es irrelevante), ingrese a estudiar oficialmente el 1 de septiembre del 2023, el plan de estudio de mi carrera dura 11 cuatrimestres, o sea, 3 años y 8 meses, calculando estaré graduado para el 1 de mayo de 2027. Es así para al menos para los de mi generación 2023 hacia atrás, porque para la generación 2024 el plan de estudios de todas las carreras cambio a 10 cuatrimestres, así que el cálculo de cuando se graduaran será diferente para los que tienen un 24 en el cuarto grupo de su correo institucional(representando que ingresaron en el año 2024), ejemplo: alxx-xxx-xx24@utdelacosta.edu.mx.

Esta información es fundamental para el sistema, porque el estudiante al tener un limite como estudiante vigente, también lo tendrá en la plataforma, solo tendrá acceso hasta una semana después de su día final según su plan de estudios, calculando que empezó el 1 de septiembre, esto para que de tiempo de ir despidiéndose y disfrutar sus últimos días en la plataforma.


2). Orden Jerárquico 
Ahora lo que sigue es explicar la estructura que tendrá la plataforma sobre los estudiantes sabiendo toda la información anterior gracias al correo institucional.
Universidad->Dirección Académica->Carrera

Existen 3 direcciones académicas en la universidad tecnológica de la costa, cada dirección académica tiene sus carreras, las carreras están ligadas a su dirección académica y las direcciones académicas están ligadas a la universidad.

En este caso usando el ejemplo al05-023-0323@utdelacosta.edu.mx pertenezco a la carrera 05-Desarrollo de Software y mi carrera esta ligada a la dirección académica DITI(dirección de tecnologías de la información), y  pues dicha dirección académica está ligada a la universidad ut de la costa.

Pero hay un detalle clave del que hay que hablar, los niveles de estudio, cada carrera se divide en dos niveles, dependiendo si es una ingeniería o una licenciatura. Todas las carreras se dividen en dos títulos, así es el plan de estudios de las universidades tecnológicas para formar en un periodo no tan largo a los estudiantes para el mundo laboral, primero hay un título que es como un título intermedio, sirve para trabajar o en caso de ya no poder o querer seguir estudiando ya tienes por lo menos un título de técnico superior universitario, pero eso no contaría como hacer la carrera completa, la carrera completa es terminar el resto de los cuatrimestres hasta recibir el título de ing o lic, dependiendo la carrera.

He de recordar que el plan de estudios del correo de ejemplo al05-023-0323@utdelacosta.edu.mx dura 11 cuatrimestres, 6 cuatrimestres de tsu y 5 cuatrimestres de ingeniería. Es así para al menos para los estudiantes de la generación 2023 hacia atrás, porque para la generación 2024 el plan de estudios de todas las carreras cambio a 10 cuatrimestres, 6 cuatrimestres de tsu y 4 de ingeniería o licenciatura, dependiendo la carrera.

1.Dirección en ciencias agropecuarias(DICA)
Técnico superior universitario en Agrobiotecnología->Ingeniería en Agrobiotecnología
Técnico superior universitario en procesos alimentarios->ingeniería en procesos alimentarios
Técnico superior universitario en acuicultura->Ingeniería en acuicultura

2.Dirección de negocios(DINE)
Técnico superior universitario en turismo-> Licenciatura en desarrollo turístico sustentable
Técnico superior universitario en administración->Licenciatura en gestión del capital humano
Técnico superior universitario  en mercadotecnia->Licenciatura en innovación de negocios y mercadotecnia
Técnico superior universitario en gastronomía->Licenciatura en Gastronomía
Técnico superior universitario en contaduría ->Licenciatura en Contaduría	

3.Dirección de Tecnologías de la información(DITI)
Técnico superior universitario en desarrollo de software multiplataforma->Ingeniería en Desarrollo y Gestión de Software
