# Recorte de barra lateral, contraste WCAG AA y modo claro/oscuro

> Parche · 03/12/2026 · Corrección del botón "Probar Conectividad" recortado en el menú lateral, ajuste de contraste para lectura cómoda (claro y oscuro) y selector de tema claro/oscuro siguiendo `modern-web-guidance`.

---

## 1. Contexto / Causa

| Problema | Causa |
|---|---|
| El bloque de Terminal Hikvision se recortaba abajo y no salía completo el botón "Probar Conectividad" | `.app-sidebar` tenía `height: 100dvh` sin scroll interno en `<nav class="sidebar-nav">`; al crecer los enlaces de Catálogos y Administración, el bloque inferior se salía del área visible |
| Textos secundarios apagados, bordes poco visibles y contraste cansado | Varias etiquetas usaban gris oscuro (`--text-muted` / `.text-secondary`), `.text-danger` y `.btn-outline-secondary` tenían bajo contraste y todas las pantallas dependían de clases oscuras fijas (`table-dark`, `bg-dark`, `text-light`) |
| Solo existía modo oscuro | `color-scheme` y `data-bs-theme` estaban fijos en `dark` sin soporte ni selector para modo claro |

---

## 2. Cambios aplicados

### 2.1 Barra lateral sin recorte

- En `resources/views/partials/sidebar-content.blade.php` se agregó `flex-shrink-0` al encabezado de marca y al bloque de `Terminal Hikvision`, con espaciado vertical compacto (`mt-3`, `p-2 p-xl-3`, `mb-2`).
- En `resources/css/app.css`, `.app-sidebar` usa `overflow: hidden` y `.app-sidebar .sidebar-nav` usa `flex: 1 1 auto; min-height: 0; overflow-y: auto; overscroll-behavior: contain;`, de modo que el menú hace scroll independiente sin ocultar jamás los botones de la terminal.

### 2.2 Contraste WCAG AA y tokens `light` / `dark`

- Se definieron pares de color crudos `--*-light` y `--*-dark` en `:root` con `color-scheme: light dark` y adaptación por `light-dark()`, `@media (prefers-color-scheme: dark)` y `[data-bs-theme]` (incluyendo textos semánticos, `.btn-outline-*`, `.table-dark`, `.bg-dark.bg-opacity-50`, `.badge.bg-dark`, campos de formulario y `resources/css/wijmo.css`).
- Se añadió soporte de `@media (forced-colors: active)` para alto contraste en Windows.

### 2.3 Selector de modo claro / oscuro (`#btnCambiarTema`)

- Nuevo parcial `resources/views/partials/theme-head.blade.php` con `<meta name="color-scheme" content="light dark">` y script inline con `nonce="{{ Vite::cspNonce() }}"` para evitar FOUC al cargar.
- Selector `#btnCambiarTema` en la barra superior (`resources/views/layouts/app.blade.php`) y en el login (`resources/views/auth/login.blade.php`), sincronizado por `initThemeToggle()` en `resources/js/app.js` con `localStorage`, evento `storage` entre pestañas y retorno automático a preferencia del sistema.
- Prueba agregada en `tests/Feature/SecurityHeadersTest.php` (`test_pages_include_color_scheme_meta_and_theme_toggle`).

---

## 3. Archivos afectados

| Tipo | Archivos |
|---|---|
| Nuevos | `resources/views/partials/theme-head.blade.php`, este documento (`docs/parches/2026-12-03/08-15_sidebar-contraste-y-modo-claro.md`) |
| Modificados | `resources/css/app.css`, `resources/css/wijmo.css`, `resources/js/app.js`, `resources/views/partials/sidebar-content.blade.php`, `resources/views/layouts/app.blade.php`, `resources/views/auth/login.blade.php`, `resources/views/auth/no-permissions.blade.php`, `resources/views/errors/403.blade.php`, `tests/Feature/SecurityHeadersTest.php`, `docs/README.md` |

---

## 4. Cómo verificar

1. `npm run build` y `php artisan optimize:clear`.
2. `./vendor/bin/phpunit --no-progress`: pasan **163 pruebas** (914 aserciones).
3. En escritorio (altura de laptop) y en móvil: el menú hace scroll independiente y **Probar Conectividad** siempre queda completo arriba del borde inferior.
4. Usar **Modo claro / Modo oscuro** en el login y en la barra superior; recargar para comprobar persistencia sin parpadeo y legibilidad en tarjetas, tablas Wijmo y gráficas.
