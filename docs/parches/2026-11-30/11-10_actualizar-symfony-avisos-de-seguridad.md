# Actualizar Symfony por avisos de seguridad del 25/11/2026

> Parche · 30/11/2026 · Revisión periódica de dependencias (SE-14): `composer audit` reportó 5 avisos en 3 paquetes.

---

## 1. Contexto / Causa

| Paquete | Versión | Aviso | Riesgo en el checador |
|---|---|---|---|
| `symfony/http-kernel` | 7.4.23 | CVE-2026-133743: encabezados reenviados sin confianza cambian las URLs de `asset()` y `absolute_url()` (arreglo incompleto de CVE-2026-123339) | Bajo: el sistema no usa fragmentos en línea |
| `symfony/routing` | 7.4.23 | CVE-2026-133746 y CVE-2026-133754: `UrlGenerator` puede generar URLs hacia otro dominio | Bajo: Laravel genera sus URLs con su propio generador |
| `symfony/mailer` | 7.4.22 | CVE-2026-133751 y CVE-2026-133755: un intermediario puede saltarse `require_tls` o inyectar respuestas después de STARTTLS | Bajo: el sistema no envía correos |

Los tres se corrigen desde la 7.4.24, que cabe en `laravel/framework ^12.0`. Se actualizó aunque el riesgo sea bajo, como en las revisiones anteriores.

---

## 2. Fix aplicado

`composer update symfony/http-kernel symfony/routing symfony/mailer --with-dependencies`. Solo cambia `composer.lock`:

| Paquete | Antes | Después |
|---|---|---|
| `symfony/http-kernel` | 7.4.23 | 7.4.25 |
| `symfony/http-foundation` | 7.4.23 | 7.4.25 |
| `symfony/routing` | 7.4.23 | 7.4.24 |
| `symfony/mailer` | 7.4.22 | 7.4.24 |
| `symfony/mime` | 7.4.22 | 7.4.24 |
| `symfony/var-dumper` | 7.4.22 | 7.4.24 |
| `symfony/polyfill-php85` | 1.43.0 | 1.44.0 |
| `egulias/email-validator` | 4.0.4 | 4.0.5 |

---

## 3. Archivos afectados

| Tipo | Archivos |
|---|---|
| Nuevos | Este documento |
| Modificados | `composer.lock`, `docs/pendientes/seguridad/resuelto.md` (SE-14), `docs/README.md` |

---

## 4. Pasos manuales

1. `git pull`
2. `composer install`
3. No hay migraciones.
4. `php artisan optimize:clear`

---

## 5. Cómo verificar

1. `composer audit`: "No security vulnerability advisories found".
2. `php artisan test`: deben pasar las **143**.

---

## 6. Notas / deuda técnica

| Prioridad | Pendiente | Detalle |
|---|---|---|
| 🟢 Baja | Revisión periódica | Correr `composer audit` y `npm audit` al menos cada semana y antes de cada entrega; Symfony publica avisos seguido |
