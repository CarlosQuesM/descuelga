# Descuelga

CRM jurídico para despachos pequeños. Prueba técnica de Carlos Quesada. Todos los datos son ficticios.

> En construcción: de momento, el acceso y la base para publicarla.

## Ponerla en marcha

Hace falta PHP 8.4 o superior, Composer y Node 22.

```
composer setup
```

Después, pon una contraseña en `DEMO_PASSWORD` dentro de `.env` y crea el usuario de prueba:

```
php artisan db:seed
```

Con Laravel Herd se abre en http://descuelga.test. Sin Herd, `php artisan serve`.

Para las pruebas automáticas, `php artisan test`.

## Publicarla

La imagen se construye con el `Dockerfile`. Las variables `APP_KEY`, `APP_URL`, `DB_URL`, `DEMO_EMAIL` y `DEMO_PASSWORD` se ponen en el servidor, nunca en el repositorio. Las migraciones se lanzan aparte con `php artisan migrate --force`.

- `/up` dice si la aplicación está encendida, sin tocar la base de datos.
- `/estado` mide lo que tarda en responder la base de datos.
