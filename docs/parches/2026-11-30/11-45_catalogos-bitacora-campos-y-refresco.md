# Catálogos de departamentos y puestos, bitácora, campos obligatorios y refresco del dashboard

> Parche · 30/11/2026 · Pendientes de Danny que no dependían de nadie: nota 15 y nota 17 de Oscar, pantalla de bitácora (deuda de `docs/parches/2026-11-23/09-10_perfiles-y-permisos.md`), monitor que se actualiza solo y nomenclatura en las pruebas (deuda de `docs/parches/2026-11-23/11-20_nomenclatura-en-todo-el-codigo.md`).

---

## 1. Contexto / Causa

| Pendiente | Antes |
|---|---|
| Nota 15: departamento y puesto como catálogo | Texto libre: "Almacen" y "Almacén" contaban como dos departamentos |
| Nota 17: campos opcionales configurables | RFC, CURP, NSS y tipo de sangre siempre opcionales |
| Bitácora | Solo se podía consultar en DBeaver |
| Monitor del dashboard | Solo se actualizaba con "Refrescar" o al sincronizar |
| Pruebas automáticas | Sus variables no seguían la nomenclatura |

---

## 2. Fix aplicado

### 2.1 Departamentos y puestos (nota 15)

| Qué | Cómo quedó |
|---|---|
| Dónde | Catálogos → Departamentos y Catálogos → Puestos (`/catalogos/departamentos`, `/catalogos/puestos`) |
| Carga inicial | La migración crea los dos catálogos con los textos que ya tenían los empleados; no se pierde nada |
| Formulario del empleado | Departamento y puesto son listas (`cbDepartamento`, `cbPuesto`) con los valores activos. El servidor rechaza un valor fuera del catálogo, salvo el que el empleado ya tenía (aunque se haya desactivado) |
| Renombrar | Actualiza a los empleados que lo tienen y, en departamentos, a las asignaciones de rotación por departamento; avisa cuántos se actualizaron |
| Eliminar | Solo si nadie lo usa; si está en uso, se desactiva |
| Datos que entran por fuera del formulario | Si un empleado se guarda con un departamento o puesto nuevo (consola, importación), se agrega al catálogo |
| Diseño | El empleado sigue guardando el nombre (no un id) porque las rotaciones, los filtros del kardex y el Excel lo usan; renombrar en el catálogo mantiene todo al día. Se usa un solo controlador para los catálogos de nombre + descripción, como `CatalogosBasicos` del sistema de tickets |
| Permisos | `catalogos.consultar` y `catalogos.administrar` |

### 2.2 Campos de la ficha (nota 17)

Catálogos → Campos de la ficha (`/catalogos/campos-ficha`): se marca cuáles de RFC, CURP, NSS y tipo de sangre son obligatorios. Se guarda en la tabla nueva `settings` (`employee.required_fields`). Un campo solo se exige a quien tiene permiso para capturarlo (datos personales o datos de salud), el formulario lo marca con asterisco y queda en la bitácora.

### 2.3 Bitácora

| Qué | Cómo quedó |
|---|---|
| Dónde | Administración → Bitácora (`/bitacora`) |
| Permiso | `bitacora.consultar` (nuevo); lo tiene el administrador |
| Filtros | Fechas (últimos 7 días por omisión, máximo 93), usuario, módulo, acción y texto de la descripción |
| Vista | 50 por página; fecha, usuario (o "Consola"), acción, descripción, IP y "Ver" con antes → después. RFC, CURP, NSS y tipo de sangre aparecen como `[protegido]` |
| Solo lectura | No hay forma de editar ni borrar registros |

### 2.4 Monitor del dashboard

Se actualiza solo cada minuto mientras la pestaña está a la vista, y de inmediato al volver a ella. No consulta mientras la pestaña está oculta. La pantalla dice "se actualiza cada minuto".

### 2.5 Pruebas

Variables de `tests/` con la nomenclatura (`$lstChecadas`, `$dataCambios`, `$lstEventosTerminal`…). Nuevo `registrarCatalogos()` en `tests/TestCase.php` para las pruebas que usan el formulario del empleado.

---

## 3. Archivos afectados

| Tipo | Archivos |
|---|---|
| Nuevos | `database/migrations/2026_11_30_000001_create_departments_and_positions_tables.php`, `app/Models/{Department,Position,Setting}.php`, `app/Support/EmployeeFields.php`, `app/Http/Controllers/Catalog/{BasicCatalogController,EmployeeFieldsController}.php`, `app/Http/Controllers/Admin/AuditLogController.php`, `resources/views/catalogs/{basic,employee-fields}.blade.php`, `resources/views/admin/audit/index.blade.php`, `tests/Feature/CatalogsAndAuditTest.php`, este documento |
| Modificados | `app/Models/Employee.php`, `app/Http/Controllers/EmployeeController.php`, `app/Http/Requests/EmployeeFormRequest.php`, `app/Support/Permissions.php`, `app/Models/User.php`, `routes/web.php`, `resources/views/employees/index.blade.php`, `resources/views/dashboard.blade.php`, `resources/views/partials/sidebar-content.blade.php`, varias pruebas de `tests/`, documentación |

---

## 4. Pasos manuales

1. `git pull`
2. `php artisan migrate` (crea `departments`, `positions` y `settings`, y carga los catálogos con los datos actuales).
3. `php artisan permisos:sincronizar` (agrega `bitacora.consultar`).
4. `php artisan optimize:clear`, `npm run build` y Ctrl + F5.

---

## 5. Cómo verificar

1. `php artisan test`: deben pasar las **152** (nuevas: las 9 de `CatalogsAndAuditTest`).
2. Catálogos → Departamentos: aparecen los que ya tenían los empleados con su número de empleados. Renombrar uno: aviso "Se actualizaron N empleado(s)" y en Empleados aparece el nombre nuevo.
3. Empleados → editar: departamento y puesto son listas.
4. Catálogos → Campos de la ficha: marcar RFC. Al guardar un empleado sin RFC: "El RFC es obligatorio."
5. Administración → Bitácora: filtrar por módulo "Catálogos" y abrir "Ver" en un cambio.
6. Dashboard: dejarlo abierto un minuto; la hora de "Última actualización" cambia sola.

---

## 6. Notas / deuda técnica

| Prioridad | Pendiente | Detalle |
|---|---|---|
| 🟢 Baja | Departamento por id | Si algún día se necesita historial de cambios de nombre, pasar `employees.department` a `department_id`; hoy el nombre basta y renombrar actualiza en cascada |
| 🟢 Baja | Turnos: lista de departamentos | Resuelto el 02/12/2026 en `docs/parches/2026-12-02/22-35_seguridad-laravel-departamentos-turnos-y-accesibilidad.md` (`WorkShiftController::index()` ahora combina `Department::active()` con los departamentos de empleados) |
