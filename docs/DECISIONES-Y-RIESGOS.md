# Decisiones técnicas, riesgos y pendientes

## 1. Decisiones de arquitectura

| Decisión | Justificación |
|---|---|
| **3 capas** (Controller → Service → Eloquent) | Separar HTTP, negocio y persistencia (requisito). Controladores delgados, lógica testeable. |
| **Form Requests** para validación | Centraliza reglas fuera del controlador; responde 422 automático. |
| **Sanctum SPA (cookie HttpOnly)** en vez de token en localStorage | La cookie HttpOnly **no es legible por JavaScript** → inmune al robo de token por XSS. |
| **Modelo `User` → tabla `usuarios`** | Respeta el diagrama de la prueba sin pelear con las convenciones de auth de Laravel. |
| **Tablas en español** (`personas`, `usuarios`, `roles`...) | Coherencia con el diagrama entregado. |
| **Policies** (`UserPolicy`) | Autorización por rol y dueño del recurso en el servidor. |
| **Baja lógica por estado** (`status='eliminado'`) + **reactivación** | Eliminar no borra la fila (auditoría); recrear la misma cédula reactiva la misma cuenta. Ver §3. |
| **Reglas de validación reutilizables** (`StoreUsuarioRequest::reglas/mensajes`) | El alta individual y la carga masiva validan **idéntico** sin duplicar código (DRY). |

## 2. Seguridad y concurrencia

### Unicidad del correo bajo concurrencia (la "trampa")
Tres capas combinadas (`UsuarioService`):
1. **Transacción** atómica (persona + usuario).
2. **`lockForUpdate`** sobre los correos del mismo prefijo → serializa peticiones concurrentes.
3. **Restricción `UNIQUE`** + **reintento** ante el error 1062 → cubre el caso borde de dos
   inserciones simultáneas de un correo que aún no existía.

### Sesión única activa
Autenticación por sesión (tabla `sessions`). Al hacer login se eliminan las demás sesiones
del usuario (`user_id`). La presencia de la fila de sesión es la fuente de verdad (sin flag).

### Bloqueo por intentos
`failed_attempts` se incrementa en cada fallo y **se reinicia al acertar** (consecutivos). Al
3.º → `status = bloqueado`. Desbloqueo solo por administrador, auditado.

### Anti-enumeración
- Login: usuario inexistente y contraseña incorrecta devuelven el **mismo** `401`.
- Recuperación: respuesta genérica sin importar si el correo existe.

### Otras medidas
- Contraseñas con `bcrypt` (cast `hashed`), nunca en texto plano.
- `$fillable` contra *mass assignment*; `$hidden` oculta el password en JSON.
- Recuperación con **token de un solo uso** y expiración (60 min).
- Auditoría de accesos (`bitacora_accesos`) y de acciones administrativas (`auditorias`), sin secretos.

## 3. Base de datos y rendimiento

- **Índices**: únicos en `email`, `username`, `identificacion`, `persona_id`; índice en `status`
  y en `bitacora_accesos(usuario_id, evento)` y `created_at` para el dashboard.
- **Justificación de índice (EXPLAIN)**: la consulta de login
  `SELECT * FROM usuarios WHERE email = ?` resuelve con `type=const`, `key=usuarios_email_unique`,
  `rows=1` (acceso directo). Sin el índice sería un *full scan* proporcional al número de usuarios.
- **Procedimiento almacenado**: `sp_dashboard_indicadores(dias)` calcula los indicadores en el servidor.
- **N+1 evitado**: listados con *eager loading* (`with('persona','roles')`).
- **Consultas parametrizadas** (Eloquent / bindings) en todo el código.

### Baja lógica por estado y reactivación (decisión de dominio)
"Eliminar" **no borra** la fila: marca `status = 'eliminado'` y la conserva para auditoría
(puede estar referenciada por `bitacora_accesos`/`auditorias`). Al eliminar se cierran también
sus sesiones. Como **una cédula identifica a una persona para siempre**, volver a registrarla
**reactiva la misma cuenta** (mismo `id` y mismo correo) en vez de duplicar filas; el admin le
asigna usuario y contraseña al reactivar. Login y listados **excluyen** las cuentas `eliminado`.

**Alternativa evaluada y descartada:** un modelo *append-only* (cada recreación = fila nueva,
conservando la anterior como histórico). Requería **unicidad condicional** —única solo entre
cuentas no eliminadas—, que en MySQL (sin índices parciales `WHERE` como PostgreSQL) se emula
con una **columna generada** que vale `NULL` cuando `status='eliminado'` + índice `UNIQUE`
(admite múltiples `NULL`). Se descartó: añadía complejidad sin beneficio real para este dominio
(una persona → una cuenta), y la reactivación conserva la trazabilidad igual (cada transición
queda en `auditorias`).

### Carga masiva (CSV/XLSX)
`CargaMasivaService` lee el archivo con **PhpSpreadsheet** y valida **cada fila con las mismas
reglas** del alta individual (`StoreUsuarioRequest::reglas/mensajes`). Cada usuario se crea con
`UsuarioService`, heredando correo único, control de concurrencia y reactivación. El proceso es
**fila por fila**: una fila inválida no detiene el resto y se reporta su error. **Reprocesar el
mismo archivo no duplica** (una cédula con cuenta activa es rechazada por la validación). Además
recupera el cero inicial de la cédula y convierte fechas en formato serial de Excel.

## 4. Migración a otro motor (PostgreSQL / SQL Server)

- **Tipos**: `enum` de MySQL → en PostgreSQL usar `CHECK` o tipo `enum` nativo; en SQL Server, `CHECK`.
  `JSON` existe en los tres (en SQL Server como `nvarchar(max)` + funciones JSON).
- **Autoincremento**: MySQL `AUTO_INCREMENT` → PostgreSQL `SERIAL/IDENTITY`, SQL Server `IDENTITY`.
  Laravel lo abstrae con `$table->id()`.
- **Fechas**: `NOW() - INTERVAL n DAY` (MySQL) → PostgreSQL `NOW() - (n || ' days')::interval`;
  SQL Server `DATEADD(DAY, -n, GETDATE())`. El procedimiento almacenado debería reescribirse por motor.
- **Estrategia**: las migraciones de Laravel son portables; solo el **procedimiento almacenado** y
  cualquier SQL crudo requieren una versión por motor. El resto del código usa el query builder, agnóstico.

## 5. Riesgos y limitaciones

- La recuperación de contraseña envía el correo al **log** por defecto (funciona en cualquier entorno);
  en local se puede ver en una bandeja con **Mailpit** (incluido con Laragon, `http://localhost:8025`),
  y en producción se configuraría un SMTP real.
- La "sesión única" depende del driver de sesión en base de datos (configurado).
- El procedimiento almacenado es específico de MySQL (omitido en los tests sqlite).

## 6. Estado y mejoras futuras

**Implementado:** backend completo (auth, CRUD, concurrencia, auditoría, dashboard vía SP, carga
masiva CSV/XLSX) y frontend React (login, menú dinámico por rol desde la BD, mantenimiento de
usuarios, dashboard, carga masiva, "Mi Perfil" y recuperación de contraseña), con rutas
protegidas y autenticación por cookie.

**Mejoras futuras (fuera de alcance):**
- Recuperación de contraseña por SMTP real en producción (en local se prueba con Mailpit).
- Importación masiva asíncrona (colas) para archivos muy grandes.
