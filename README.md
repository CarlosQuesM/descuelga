# Descuelga

CRM jurídico para despachos pequeños. Prueba técnica de Carlos Quesada. Todos los datos son ficticios.

> En construcción: de momento, acceso, clientes, expedientes y archivos.

## Ponerla en marcha

Hace falta PHP 8.4 o superior, Composer y Node 22.

```
composer setup
```

Después, pon una contraseña en `DEMO_PASSWORD` dentro de `.env` y crea el usuario de prueba y los datos ficticios:

```
php artisan db:seed
```

Con Laravel Herd se abre en http://descuelga.test. Sin Herd, `php artisan serve`.

Para las pruebas automáticas, `php artisan test`.

## Cómo está organizado

- `app/Models`: clientes, expedientes y documentos. `Concerns/Buscable` es la búsqueda sin tildes que comparten.
- `app/Enums`: estados, jurisdicciones y tipos. `TipoArchivo` reconoce los archivos por su contenido.
- `app/Http/Requests`: qué se admite en cada formulario.
- `resources/views`: pantallas. En `components`, las piezas que se repiten.
- `database/seeders`: datos ficticios. Los PDF están marcados como ficticios.

Los archivos se guardan en la base de datos, con un máximo de 4 MB. En un producto real irían en un almacenamiento aparte.

## Publicarla

La imagen se construye con el `Dockerfile`. Las variables `APP_KEY`, `APP_URL`, `DB_URL`, `DEMO_EMAIL` y `DEMO_PASSWORD` se ponen en el servidor, nunca en el repositorio. Las migraciones se lanzan aparte con `php artisan migrate --force`.

- `/up` dice si la aplicación está encendida, sin tocar la base de datos.
- `/estado` mide lo que tarda en responder la base de datos.
