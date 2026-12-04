# Prueba Senior — Laravel & React.js (Viamática)

API REST en **Laravel 13** para autenticación y administración de usuarios, con control de
concurrencia, auditoría, permisos por rol/dueño y recuperación de contraseña, más un frontend
**React (Vite 5)** con login, menú dinámico por rol, CRUD de usuarios, dashboard, carga masiva
y "Mi Perfil".

---

## Stack

| Componente | Versión |
|---|---|
| PHP | 8.3 |
| Laravel | 13 |
| Base de datos | MySQL 8.4 |
| Autenticación | Laravel Sanctum (SPA, cookie HttpOnly) |
| Frontend | React 18 + Vite 5 + React Router + Axios |

## Estructura del repositorio

```
viamatica/
├── backend/     API Laravel
├── frontend/    App React (Vite)
└── README.md
```

---

## Requisitos previos

- PHP 8.3+ y Composer 2
- MySQL 8+
- Node 18+ (para el frontend)

## Instalación del backend (reproducible)

```bash
cd backend

# 1. Dependencias
composer install

# 2. Variables de entorno
cp .env.example .env
php artisan key:generate

# 3. Crear la base de datos (ajusta usuario/clave segun tu entorno)
mysql -u root -e "CREATE DATABASE IF NOT EXISTS viamatica CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 4. Migraciones + datos de prueba
php artisan migrate --seed

# 5. Levantar el servidor
php artisan serve
# API disponible en http://localhost:8000
```

> El procedimiento almacenado `sp_dashboard_indicadores` se crea automáticamente con las migraciones (solo en MySQL).
> La lectura de CSV/XLSX de la carga masiva usa `phpoffice/phpspreadsheet` (se instala con `composer install`).

## Instalación del frontend

```bash
cd frontend

# 1. Dependencias
npm install

# 2. (Opcional) URL del backend: crea .env con
#    VITE_API_URL=http://localhost:8000   (valor por defecto si se omite)

# 3. Levantar el servidor de desarrollo
npm run dev
# App disponible en http://localhost:5173
```

> El backend ya permite el origen `http://localhost:5173` (CORS + Sanctum stateful). Para producción: `npm run build`.

## Pruebas automatizadas

```bash
cd backend
php artisan test
```

Las pruebas corren sobre **SQLite en memoria** (aisladas, no tocan la BD real). Cubren:
login, bloqueo por intentos, permisos por rol/dueño, duplicidad de correo/identificación,
recuperación de contraseña, CRUD, **reactivación al recrear** y **carga masiva** (válidos/errores,
reproceso sin duplicar, permiso solo-admin). Todas usan `RefreshDatabase` (integración real con BD).

## Credenciales de prueba

| Rol | Usuario | Contraseña | Correo |
|---|---|---|---|
| Administrador | `JuanP2025` | `Admin.123` | admin@mail.com |
| Usuario común | `MariaL2025` | `User.123` | mlopezv@mail.com |

## Cómo probar la recuperación de contraseña

1. En el login, click en **"Recuperar"** e ingresa el correo de un usuario (ej. `mlopezv@mail.com`).
2. El sistema genera un enlace de recuperación. Según la configuración del correo (`.env`):
   - **Por defecto (`MAIL_MAILER=log`)**: el enlace queda en `backend/storage/logs/laravel.log`
     (busca la línea con `http://localhost:5173/reset-password?token=...`).
   - **Con Mailpit (`MAIL_MAILER=smtp`)**: el correo llega a la bandeja web `http://localhost:8025`.
3. Abre ese enlace en el navegador → te lleva a la pantalla de **nueva contraseña**.
4. Define la nueva clave (mín. 8, una mayúscula, un signo, sin espacios) y confírmala.
5. Inicia sesión con la nueva contraseña.

> El enlace es de **un solo uso** y expira a los **60 minutos**.

---

## Endpoints principales

| Método | Ruta | Descripción | Acceso |
|---|---|---|---|
| POST | `/api/login` | Login por correo **o** usuario | Público |
| POST | `/api/logout` | Cerrar sesión | Autenticado |
| GET | `/api/me` | Perfil + menú según rol | Autenticado |
| POST | `/api/forgot-password` | Solicitar enlace de recuperación | Público |
| POST | `/api/reset-password` | Restablecer con token | Público |
| GET | `/api/usuarios` | Listar (paginación, filtros, orden) | Admin |
| POST | `/api/usuarios` | Crear (correo autogenerado) | Admin |
| GET | `/api/usuarios/{id}` | Ver | Admin o dueño |
| PUT/PATCH | `/api/usuarios/{id}` | Editar | Admin o dueño |
| DELETE | `/api/usuarios/{id}` | Eliminar (baja lógica: `status='eliminado'`) | Admin |
| POST | `/api/usuarios/carga-masiva` | Importación masiva CSV/XLSX (reporte por fila) | Admin |
| POST | `/api/usuarios/{id}/desbloquear` | Desbloquear cuenta | Admin |
| PATCH | `/api/usuarios/{id}/estado` | Cambiar estado | Admin |
| GET | `/api/dashboard/indicadores` | Indicadores (vía SP) | Admin |
| GET | `/api/roles` | Lista de roles (para formularios) | Autenticado |

### Autenticación SPA (cookie)

El frontend debe, antes del login, solicitar la cookie CSRF:

```
GET /sanctum/csrf-cookie   → luego POST /api/login
```

---

## Arquitectura

Separación de responsabilidades en 3 capas (requisito de la prueba):

```
HTTP (Controllers + Form Requests)  →  Negocio (Services)  →  Persistencia (Eloquent/BD)
```

- **Form Requests**: validación centralizada (`StoreUsuarioRequest`, `LoginRequest`, etc.).
- **Services**: lógica de negocio (`UsuarioService`, `AuthService`, `GeneradorCorreoService`, `AuditoriaService`).
- **Policies**: autorización por rol y dueño del recurso (`UserPolicy`).
- **Resources**: contrato JSON consistente (`UserResource`).

Ver decisiones, riesgos y pendientes en [docs/DECISIONES-Y-RIESGOS.md](docs/DECISIONES-Y-RIESGOS.md).

---

## Comandos útiles en Linux

```bash
# Permisos de carpetas escribibles (en un servidor Linux)
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache

# Migraciones
php artisan migrate            # aplica pendientes (incremental, producción)
php artisan migrate:fresh --seed   # reconstruye desde cero (solo desarrollo)

# Diagnóstico de logs
tail -f storage/logs/laravel.log           # seguir el log en vivo
grep -i "error" storage/logs/laravel.log   # buscar errores

# Cache de configuración (producción)
php artisan config:cache
php artisan config:clear
```

> Los correos de recuperación van por defecto al log (`storage/logs/laravel.log`). Para verlos en una
> bandeja visual, usa **Mailpit** (incluido con Laragon): pon `MAIL_MAILER=smtp` y `MAIL_PORT=1025` en el
> `.env`; la bandeja queda en `http://localhost:8025`.

## Scripts SQL

El esquema y el procedimiento almacenado se exportan en
[backend/database/sql/schema.sql](backend/database/sql/schema.sql). La fuente de verdad son
las migraciones de `backend/database/migrations/`.
