# Descuelga

CRM para despachos de abogados pequeños, pensado para un momento concreto: **suena el teléfono, es un cliente y hay que saber qué decirle**.

Prueba técnica de Carlos Quesada para Derecho Virtual. Todos los datos son ficticios.

Hecha con Laravel 13, PHP 8.5, Blade, Tailwind 4, PostgreSQL en Neon y Groq para la IA. Publicada en Vercel con Docker. Todo con planes gratuitos.

## Dos formas de verla

| | Para qué | Qué hace falta |
| --- | --- | --- |
| **1. En la web publicada** | Usar la aplicación | Solo un navegador. Entra en **https://descuelga.vercel.app** con el usuario y la contraseña del correo de entrega. Ya tiene los datos de ejemplo y la IA activada |
| **2. En tu ordenador** | Revisar el código, cambiarlo o pasar las pruebas | Instalar PHP, Composer y Node. Los pasos están en [Instalarla en tu ordenador](#instalarla-en-tu-ordenador) |

**Para probarla no hay que instalar nada:** basta con la web. Las dos funcionan igual y tienen los mismos datos de ejemplo.

## Qué problema resuelve

Cuando un cliente llama, nadie encuentra a la primera sus papeles ni sabe en qué punto está su asunto. Aquí se escriben dos o tres letras de su nombre, se pulsa «Descolgar» y sale en una sola pantalla quién es, en qué fase está su asunto, qué se le puede contar, qué hay que pedirle y qué es solo para el despacho.

No pretende ser un programa de gestión completo. Se centra en la llamada: la IA lee un documento para que, cuando el cliente llame, ya se sepa qué contarle y qué pedirle.

## Qué se ha construido

**Lo que se pedía**

- Acceso con usuario y contraseña.
- Clientes: crear, editar y buscar, sin que importen las tildes ni las mayúsculas.
- Expedientes, siempre vinculados a su cliente.
- Archivos PDF, Word, JPG y PNG: subirlos, encontrarlos y abrirlos.

**Lo que he añadido, y por qué**

- **Pantalla de llamada.** Es el centro de la aplicación. Al colgar, la nota y lo que se ha prometido quedan guardados en el expediente.
- **Aviso de lo que vence y de lo que está sin revisar.** Un plazo olvidado es lo más caro que hay en un despacho. Si alguien sube una citación y nadie la ha revisado, se avisa también durante la llamada, porque lo que se le iba a contar al cliente puede haber cambiado.
- **Lectura de documentos con IA.** De una citación saca las fechas, un resumen, lo que se le puede contar al cliente y lo que hay que pedirle.
- **Preguntas a un documento.** «Si se retrasa 30 días, ¿cuánto descuenta?» La respuesta viene con la frase del contrato y su página.
- **Asistente.** Se le pregunta por un cliente o por un expediente y contesta con lo que hay en las fichas.
- **Resumen para el cliente.** Un enlace que caduca, con lo que el abogado ya le puede contar por teléfono. Evita la segunda llamada, la de «¿a qué hora era?».

## Un recorrido de cinco minutos

Sirve para la web publicada y para tu ordenador.

1. En el inicio, busca a **Marta Rueda** y descuelga. Todavía no hay fecha de juicio, pero un aviso dice que hay una citación sin revisar.
2. Abre la citación con **Leer con IA**. Salen el juicio y un plazo, cada uno con su frase. En «Puedes contarle», compara el texto nuevo con el que había: **«Cambiarlo por esto»** viene marcado porque la citación está sin revisar. Guarda.
3. Vuelve a descolgar: ahora ya se sabe qué contarle. Cuelga y crea el resumen para el cliente.
4. En el expediente de **Martín Olmedo**, lee el «Contrato de reforma» y hazle una pregunta. Pulsa la página de la respuesta y el PDF se abre por ella.
5. Abre el **asistente** y escribe «Marta», después «sobre el despido» y después «¿me debe dinero?».

La IA usa un plan gratuito con un límite por minuto. Si se agota, la aplicación lo dice y sigue funcionando: basta con esperar un minuto.

## Qué IA se ha usado y para qué

### Dentro de la aplicación: Groq, con el modelo `openai/gpt-oss-120b`

| Dónde | Qué hace la IA | Cómo se comprueba |
| --- | --- | --- |
| Leer un documento | Propone fechas, resumen, qué contar y qué pedir | Cada fecha y cada cosa que pedir trae una frase. Si la frase no está en el documento, o la fecha no está en la frase, se descarta y se avisa. No se guarda nada hasta que el abogado lo confirma |
| Preguntar a un documento | Contesta y señala la frase | Sin una frase del documento que lo demuestre, no hay respuesta. También se comprueban las fechas y las cifras |
| Asistente | Solo elige cuál de doce consultas contesta a la pregunta | La respuesta sale de la base de datos. La IA no recibe las fichas ni escribe la respuesta |

- **Datos personales.** Antes de enviar un texto, los nombres, DNI, teléfonos, correos y direcciones se cambian por marcas: «Marta Rueda» pasa a ser `[CLIENTE_1]`. La pantalla de lectura enseña el texto exacto que ha recibido la IA. No es infalible: un nombre que no está en la ficha y no lleva «don» o «Sra.» delante puede escaparse.
- **El asistente prepara cambios, pero no los guarda.** Puede preparar un cliente nuevo o un cambio de fase, y los guarda una persona al pulsar un botón. Esas órdenes se entienden con reglas fijas y no pasan por la IA, porque llevan nombres, DNI y correos.
- **Si la IA falla,** la lectura busca las fechas con reglas fijas y avisa de que lo ha hecho sin IA. El asistente se guía por palabras clave.
- **Lo que la IA no hace, a propósito:** calcular plazos, estimar precios, dar consejos ni contestar al cliente. Un error ahí tendría consecuencias y nadie lo revisaría a tiempo.

**¿Por qué Groq y no Gemini?** Empecé con la idea de usar Gemini, pero al leer sus condiciones vi que su plan gratuito no permite ofrecer la aplicación a usuarios de la Unión Europea. El contrato de Groq sí permite integrarlo y prohíbe entrenar modelos con los datos. Todo lo de Groq está en una sola clase, así que cambiar de proveedor afecta a un archivo.

### Para programar: Claude

He trabajado con Claude por fases pequeñas: propuesta, código, pruebas y explicación. **La mayor parte del código la ha escrito Claude a petición mía.** Mi parte ha sido decidir qué construir y qué dejar fuera, probar cada fase en el ordenador y en la web, corregir el rumbo y publicar.

**Las pruebas a mano las he hecho yo.** Después de cada fase he usado la aplicación en mi ordenador y en la web publicada, como lo haría un despacho, y de ahí han salido muchos arreglos. Las pruebas automáticas las ha escrito Claude, y yo las paso antes de subir cada cambio.

Estos son algunos de los fallos que salieron al probar, y cómo se resolvieron:

- La IA rellenó por su cuenta qué pasa si el cliente no acude al juicio. Ahora puede dejar ese dato vacío, y las instrucciones le dicen que no hable de lo que no está en el documento.
- El documento decía «antes del 5 de febrero» y la IA lo resumía como «el 5 de febrero». Ese día ya es tarde. Lo detecta una regla fija, que propone el día anterior y avisa en rojo.
- Hablando de Marta, «¿cuántos expedientes abiertos tenemos?» se puede entender de dos maneras. El asistente ya no adivina: pregunta si son los de Marta o los de todo el despacho.
- Al buscar el teléfono «600 000 000», que no es de nadie, salían todos los clientes: el buscador miraba el número a trozos. Lo vi al probarlo y puse la regla: las cifras tienen que coincidir en orden y desde la primera.

## Cómo está organizado

| Carpeta | Qué hay |
| --- | --- |
| `app/Lectura` | La lectura de documentos y las preguntas. `Groq` es la única clase que habla con la IA, `TextoProtegido` tapa los datos personales y `TextoOriginal` comprueba que una frase está en el documento |
| `app/Asistente` | El asistente. `Asistente` lleva la conversación, `Consulta` es la lista de lo que se puede preguntar, `Fichas` saca los datos y `Encargos` prepara los cambios |
| `app/Http/Controllers` | Reciben cada petición y deciden qué se enseña o qué se guarda |
| `app/Http/Requests` | Qué se admite en cada formulario |
| `app/Models` | Una clase por tabla: clientes, expedientes, documentos, anotaciones, pendientes y enlaces |
| `app/Enums` | Listas cerradas: fases, jurisdicciones y tipos. `TipoArchivo` reconoce los archivos por su contenido |
| `resources/views` | Las pantallas. En `components`, las piezas que se repiten |
| `database/seeders` | Los datos ficticios, con sus PDF |
| `tests/Feature` | Las pruebas |

Un cliente tiene expedientes, y cada expediente, sus archivos, su historial y sus pendientes. Un pendiente que salió de la lectura con IA recuerda de qué documento y de qué frase.

**Seguridad básica**

- Cinco intentos de acceso por minuto y el mismo mensaje exista o no el correo.
- El autor, el cliente y el número de expediente los pone el servidor: no se pueden falsear desde un formulario.
- Un cliente con expedientes o archivos no se puede eliminar. Lo impide también la base de datos.
- Los archivos se reconocen por su contenido, no por el nombre.
- El enlace del cliente lleva una clave al azar de 40 caracteres, caduca a los tres meses y se puede anular.
- Las claves están fuera del repositorio.

## Instalarla en tu ordenador

Solo hace falta para revisar el código o pasar las pruebas. Para usar la aplicación, basta con https://descuelga.vercel.app.

**Qué se necesita:** PHP 8.4.1 o superior, Composer y Node 22.18 o superior. No hace falta instalar ninguna base de datos: se usa SQLite, que es un archivo.

**1. Descarga el código y prepáralo.** La última orden instala los paquetes, crea el archivo `.env`, prepara la base de datos y compila los estilos.

```
git clone https://github.com/CarlosQuesM/descuelga.git
cd descuelga
composer setup
```

**2. Abre el archivo `.env`** y rellena:

- `DEMO_PASSWORD`: la contraseña que quieras para el usuario de prueba.
- `GROQ_API_KEY`: una clave gratuita de https://console.groq.com/keys. Es opcional. Sin ella, todo funciona menos la IA, y la aplicación lo avisa.

**3. Crea el usuario y los datos de ejemplo,** y arranca la aplicación:

```
php artisan db:seed
php artisan serve
```

**4. Entra en http://localhost:8000** con el usuario `demo@ejemplo.test` y la contraseña que hayas puesto. Con Laravel Herd no hace falta `php artisan serve`: se abre en http://descuelga.test.

### Pruebas

```
php artisan test
```

Son más de 280 y pasan en SQLite y en PostgreSQL. Ninguna sale a internet ni gasta la clave de la IA: las respuestas son simuladas, unas buenas y otras inventadas, rotas o con el límite agotado.

### Cómo se publica

Vercel construye la imagen con el `Dockerfile` en cada `git push`. En el servidor se ponen `APP_KEY`, `DB_URL` y `GROQ_API_KEY`, nunca en el repositorio. Si hay tablas nuevas, primero se lanza `php artisan migrate --force` y después se sube el código.

- `/up` dice si la aplicación está encendida, sin tocar la base de datos.
- `/estado` mide lo que tarda en responder la base de datos.

## Qué ha quedado pendiente

Se pedían pocas funciones bien hechas, así que esto se dejó fuera a propósito:

- **Permisos distintos por usuario.** Ahora todos ven lo mismo. Cada nota y cada archivo guardan quién los hizo, que es la base para ponerlos, pero qué ve cada persona lo tiene que decidir el despacho. En los datos de ejemplo hay una compañera ficticia, Sara Molina, de administración: solo aparece como quien subió las notificaciones y no puede entrar.
- **Conexión con LexNET.** Los documentos se suben a mano.
- **Leer Word y escaneos.** De momento, la IA solo lee PDF con texto. Un escaneo obligaría a enviar la imagen con los datos a la vista.
- **Documentos largos.** Por el límite del plan gratuito, la IA lee unas cinco páginas. Si hay más, avisa.
- **La llamada no es real.** No hay conexión con una centralita.

Para usarla con clientes reales harían falta, además, un contrato de tratamiento de datos con el proveedor de IA, copias de seguridad revisadas y una revisión legal.

## Qué mejoraría con más tiempo

1. Permisos para abogados y administración, decididos con el despacho.
2. Recoger las notificaciones de LexNET en lugar de subirlas.
3. Un código por SMS en el enlace del cliente y, con él, que pueda subir sus archivos.
4. Guardar en el expediente la página de cada dato, no solo la frase.
5. Que el asistente prepare un correo con lo que falta por pedir, para revisarlo antes de enviarlo.
6. Un calendario para planificar, sin quitar el aviso de lo que vence pronto.
7. Un almacenamiento aparte para los archivos. Ahora están en la base de datos, con un máximo de 4 MB.
