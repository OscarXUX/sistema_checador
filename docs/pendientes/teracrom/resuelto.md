# Teracrom: resuelto

> Pendientes · actualizado 30/11/2026 · Resueltos y parciales, con cómo se resolvieron.

---

## 1. Resumen

| Estado | Cantidad |
|---|---|
| ✅ Resuelto | 0 |
| ⚠️ Parcial | 3 |
| ❌ Sin resolver | 0 |

Detalle y evidencia: `docs/auditorias/2026-11-17/11-15_AUDITORIA_SISTEMA_CHECADOR_VS_GUIA_SEGURIDAD.md`.

---

## 2. Definiciones del sistema

| Prioridad | Pregunta | Explicación | Respuesta / Recomendación | Estado |
|---|---|---|---|---|
| 🔴 Alta | **TE-01** · ¿Cómo se registra "por qué sale" una persona? | El pedido lo menciona, pero el sistema solo guarda entrada, comida y salida | Oscar (30/11/2026): el motivo es el tipo de movimiento: entrada, salida, salida a comer, regreso de comer, salida a descanso y regreso de descanso. Falta definir P10–P13 de la propuesta (cómo se distingue el descanso, si cuenta como trabajado y su límite) | ⚠️ Parcial 30/11/2026 |
| 🟡 Media | **TE-05** · ¿Quiénes usarán el sistema y qué puede hacer cada uno? | Necesario para SE-01 y SE-02 | Propuesta: administración (todo) y consulta (dashboard y kardex) | ⚠️ Parcial 23/11/2026 |

### 2.1 TE-01 · Qué se resolvió y qué falta

Hecho: Oscar definió el "por qué sale" como el tipo de movimiento (30/11/2026). Hoy el sistema ya maneja entrada, salida, salida a comer y regreso de comer. Falta: agregar salida y regreso de descanso, para lo que antes hay que contestar P10–P13.

| Qué | Cómo quedó |
|---|---|
| Movimientos | Entrada, salida, salida a comer, regreso de comer, salida a descanso, regreso de descanso |
| Detalle | Sección 9 de `docs/propuestas/2026-11-22/23-15_propuesta-notas-oscar-perfiles-catalogos-turnos.md` |

### 2.2 TE-05 · Qué se resolvió y qué falta

Hecho: Oscar pidió la misma estructura del sistema de tickets (23/11/2026) y quedó así; el administrador crea los perfiles que hagan falta desde Administración → Perfiles. Falta: que Teracrom diga qué personas tendrán cuenta y con qué perfil.

| Qué | Cómo quedó |
|---|---|
| Perfiles de inicio | Administrador (todo) y Consulta (dashboard, empleados enmascarados, turnos y kardex) |
| Detalle | `docs/parches/2026-11-23/09-10_perfiles-y-permisos.md` |

---

## 3. Legal y licencias

| Prioridad | Pregunta | Explicación | Respuesta / Recomendación | Estado |
|---|---|---|---|---|
| 🔴 Alta | **TE-02** · ¿Quién redacta el aviso de privacidad y cómo se recaba el consentimiento para la huella? | La huella es un dato biométrico y el tipo de sangre un dato de salud (sensibles); RFC, CURP, NSS y foto son datos personales (LFPDPPP 2025) | Oscar (30/11/2026): lo redactamos nosotros. Falta el texto y los datos del responsable, que es Teracrom (razón social, domicilio y contacto para derechos ARCO) y el formato de consentimiento por escrito | ⚠️ Parcial 30/11/2026 |

### 3.1 TE-02 · Qué se resolvió y qué falta

Hecho: se decidió quién lo hace (nosotros, 30/11/2026). Falta: redactar el aviso y el formato de consentimiento, con los datos del responsable. Mientras no estén listos no se capturan huellas, rostros ni tipos de sangre reales.

---

## 4. Infraestructura

No hay.
