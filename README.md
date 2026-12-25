# IndexLibri — Backend (Laravel API)

API REST para el sistema de gestión de préstamos de libros de la Biblioteca Ventura.

## Arranque con Docker

Requiere Docker Desktop encendido.

1. Clona los dos repositorios en la misma carpeta, con estos nombres:

```bash
git clone https://github.com/RaquelVentura/IndexLibri-Backend.git indexlibri-backend
git clone https://github.com/RaquelVentura/IndexLibri-Frontend.git indexlibri-frontend
cd indexlibri-backend
```

2. Solo la primera vez: copia `.env.example` a `.env` y escribe una clave en `DOCKER_DB_PASSWORD`, otra en `ADMIN_PASSWORD` y otra en `DOCKER_MINIO_PASSWORD` (las dos últimas, mínimo 8 caracteres).
3. Desde `indexlibri-backend`, levanta la base, MinIO, la API y el front:

```bash
docker compose up -d
```

- Front: http://localhost:5173
- API: http://localhost:8000/api
- Postgres: `localhost:5433` (usuario `indexlibri`, clave `DOCKER_DB_PASSWORD`)
- Portadas (consola de MinIO): http://localhost:9101 (usuario `indexlibri`, clave `DOCKER_MINIO_PASSWORD`)

Con una base nueva se crean las tablas, los roles y el administrador. El catálogo empieza vacío.

| Para | Comando |
|---|---|
| Apagar (conserva los datos) | `docker compose down` |
| Ver mensajes y errores | `docker compose logs -f` |
| Usar artisan | `docker compose exec backend php artisan ...` |
| Copiar las portadas a `portadas/` | `docker compose cp minio:/data portadas` |
| Respaldar la base | `docker compose exec db pg_dump -U indexlibri -f /tmp/r.sql indexlibri` y `docker compose cp db:/tmp/r.sql respaldo.sql` |

**Cuidado:** `docker compose down -v` borra la base de datos y las portadas.

Si actualizas una copia anterior, agrega `DOCKER_MINIO_PASSWORD` a tu `.env` y usa `docker compose up -d --build`.

Si cambias `DOCKER_DB_PASSWORD` después del primer arranque, la base conserva la clave anterior.

## Pruebas

Usan una base aparte, `indexlibri_test`, que se vacía en cada ejecución. Créala una sola vez:

```bash
docker compose exec db createdb -U indexlibri indexlibri_test
```

```bash
docker compose exec backend vendor/bin/phpunit
```

## Arranque sin Docker

### Requisitos

- PHP 8.2+
- Composer
- PostgreSQL 13+

### Instalación

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Configura las variables `DB_*` de `.env` con los datos de tu PostgreSQL y escribe una contraseña en `ADMIN_PASSWORD` (mínimo 8 caracteres).

```bash
php artisan migrate
php artisan db:seed
php artisan serve
```

Esto crea el usuario administrador con el `ADMIN_EMAIL` y la `ADMIN_PASSWORD` de tu `.env`. Solo se usan al crearlo: cambiarlos después no modifica la cuenta.

Sin MinIO la app funciona, pero no se pueden subir portadas. Para usar uno propio, define `MINIO_ENDPOINT`, `MINIO_PUBLIC_URL`, `MINIO_USER` y `MINIO_PASSWORD` en `.env` y ejecuta `php artisan covers:prepare`.

## Autenticación

La API usa Laravel Sanctum con tokens tipo Bearer (no cookies). El flujo es:

1. `POST /api/login` con `email` y `password` → devuelve `token` y datos del usuario.
2. En cada petición posterior, enviar el header `Authorization: Bearer {token}`.
3. `POST /api/logout` invalida el token actual.

## Roles

- `administrador`: gestión completa (usuarios, libros, categorías, préstamos).
- `encargado`: gestión de libros, categorías y préstamos (no usuarios).
- `cliente`: consulta libros y solicita/consulta sus propios préstamos.

## Endpoints principales

- `GET /api/books`: acepta `search`, `category_id`, `only_available`, `sort=recientes` y `per_page` (hasta 60).
- `POST` y `DELETE /api/books/{id}/portada`: sube (campo `cover`; JPG, PNG o WebP de hasta 5 MB) o quita la portada.
- `GET /api/libros-de-bienvenida`: 2 libros al azar para la pantalla de ingreso. No pide sesión y solo entrega título, autor y portada.
- `GET /api/sugerencias`: 4 libros disponibles según las categorías que la persona visita o pide; al azar si aún no hay actividad.
- `POST /api/categories/{id}/visita`: suma una visita. Solo se guarda un conteo por categoría.
- `POST /api/loans` (personal) y `POST /api/loans/{id}/aprobar`: piden `condition`, el estado en que se entrega el libro (`como_nuevo`, `bueno`, `desgastado`, `rayado` o `roto`), y aceptan `condition_notes`.
- `POST /api/loans/{id}/devolver`: pide `condition` y `damaged` (si se dañó en ese préstamo), y acepta `condition_notes`.
- `GET /api/books/{id}/ultimo-estado`: cómo volvió el libro la última vez.
- `GET` y `PUT /api/clientes/{id}/historial`: cómo cuida los libros un lector, notas y `lending_block_reason`. Con un motivo escrito no se le presta. Solo lo ve el personal.

Ver `documentacion-tecnica.md` (o el Google Doc) para el detalle completo de cada endpoint, controlador, modelo y regla de negocio.
