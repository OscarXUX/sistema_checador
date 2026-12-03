# Seguridad de Laravel, departamentos del catálogo en Turnos y accesibilidad UI

> Parche · 02/12/2026 · Actualización de `laravel/framework` (`v12.72.0` → `v12.75.0`) tras auditoría de Composer, integración del catálogo `Department` en la pantalla de Turnos (deuda de `docs/parches/2026-11-30/11-45_catalogos-bitacora-campos-y-refresco.md`) y mejoras de HTML semántico, tablas responsivas y validación accesible.

---

## 1. Contexto / Causa

| Pendiente | Qué pasaba |
|---|---|
| Avisos de seguridad en `laravel/framework` (`SE-14`) | `composer audit` reportó `CVE-2026-142611` (`<12.73.0`) y `CVE-2026-142612` (`<12.74.0`) al actualizar dependencias locales |
| Deuda técnica en Turnos | `WorkShiftController::index()` armaba `$lstDepartamentos` solo con los valores ya guardados en `employees.department`, omitiendo departamentos recién creados en `Catálogos → Departamentos` sin empleados asignados |
| Usabilidad y accesibilidad UI | Faltaba `<search>` semántico en filtros de Bitácora, tokens `autocomplete` apropiados en formularios de Usuarios, tarjetas responsivas con `@container` en tablas de administración/catálogos y sincronización ARIA no intrusiva al validar formularios |

---

## 2. Cambios aplicados

### 2.1 Dependencias y auditoría de seguridad (`SE-14`)

- Se ejecutó `composer install` para aplicar las versiones de `symfony/*` (`7.4.24`/`7.4.25`) ya fijadas en el último pull.
- Se actualizó `laravel/framework` de `v12.72.0` a `v12.75.0` en `composer.lock` (junto con sus dependencias compatibles).
- `composer audit` y `npm audit --omit=dev` quedaron con **0 avisos**.

### 2.2 Catálogo de departamentos en Turnos

- En `app/Http/Controllers/WorkShiftController.php`, `$lstDepartamentos` ahora combina `Department::active()->orderBy('name')->pluck('name')` con los departamentos existentes en `$lstEmpleados`, deduplicados y ordenados de forma natural sin distinguir mayúsculas.
- Se agregó la prueba `test_shifts_view_lists_active_catalog_departments_even_without_employees` en `tests/Feature/ShiftScheduleTest.php`.

### 2.3 Mejoras de interfaz (`modern-web-guidance`)

| Qué | Cómo quedó |
|---|---|
| Semántica de filtros (`html`) | `<search>` alrededor de `#frmFiltrosBitacora` en `resources/views/admin/audit/index.blade.php` |
| Autocompletado (`html`) | `autocomplete="name"` en `#txtNombre` y `autocomplete="email" inputmode="email"` en `#txtCorreo` (quitando `autocomplete="off"`) en creación y edición de usuarios |
| Tablas responsivas (`responsive-table`) | Contenedor `.catalog-table-wrapper` (`container: catalog-table / inline-size`), `<thead>` fijo al hacer scroll y diseño apilado en tarjetas bajo `@container catalog-table (width < 640px)` con `data-label` en `#gridBitacora`, `#gridUsuarios`, `#gridCampos` y `#gridCatalogo` |
| Validación accesible (`validate-input-after-interaction`, `accessible-error-announcement`) | Helper `initFormValidationAria()` en `resources/js/app.js` + respaldo `.user-invalid-fallback` en `resources/css/app.css`: inicializa `aria-invalid="false"`, sincroniza `:user-invalid` tras interacción/envío/reset, gestiona `data-error` en `aria-describedby` y anuncia errores mediante una región viva cortés única |

---

## 3. Archivos afectados

| Tipo | Archivos |
|---|---|
| Nuevo | Este documento (`docs/parches/2026-12-02/22-35_seguridad-laravel-departamentos-turnos-y-accesibilidad.md`) |
| Modificados | `composer.lock`, `app/Http/Controllers/WorkShiftController.php`, `tests/Feature/ShiftScheduleTest.php`, `resources/views/admin/audit/index.blade.php`, `resources/views/admin/users/index.blade.php`, `resources/views/admin/users/edit.blade.php`, `resources/views/catalogs/employee-fields.blade.php`, `resources/views/catalogs/basic.blade.php`, `resources/css/app.css`, `resources/js/app.js`, `docs/README.md`, `docs/parches/2026-11-30/11-45_catalogos-bitacora-campos-y-refresco.md`, `docs/pendientes/seguridad/resuelto.md` |

---

## 4. Pasos manuales

1. `composer install`
2. `npm run build`
3. `php artisan optimize:clear`

---

## 5. Cómo verificar

1. `./vendor/bin/phpunit --no-progress`: pasan **162 pruebas** (904 aserciones).
2. `./vendor/bin/pint --test app/Http/Controllers/WorkShiftController.php tests/Feature/ShiftScheduleTest.php`: pasa sin observaciones.
3. `composer audit` y `npm audit --omit=dev`: 0 vulnerabilidades.
4. En **Turnos**, crear antes un departamento sin empleados en **Catálogos → Departamentos**: debe aparecer disponible tanto en la vista previa como en asignaciones de rotación.
