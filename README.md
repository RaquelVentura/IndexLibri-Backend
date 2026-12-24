# IndexLibri — Backend (Laravel API)

API REST para el sistema de gestión de préstamos de libros de la Biblioteca Ventura.

## Requisitos

- PHP 8.2+
- Composer
- PostgreSQL 13+

## Instalación

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Configura las variables `DB_*` de `.env` con los datos de tu PostgreSQL.

```bash
php artisan migrate
php artisan db:seed
php artisan serve
```

Esto crea un usuario administrador de prueba:

- Email: `admin@indexlibri.test`
- Password: `password123`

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

Ver `documentacion-tecnica.md` (o el Google Doc) para el detalle completo de cada endpoint, controlador, modelo y regla de negocio.
