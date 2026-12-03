# Teracrom: resuelto

> Pendientes · actualizado 02/12/2026 · Resueltos y parciales, con cómo se resolvieron.

---

## 1. Resumen

| Estado | Cantidad |
|---|---|
| ✅ Resuelto | 1 |
| ⚠️ Parcial | 2 |
| ❌ Sin resolver | 0 |

Detalle y evidencia: `docs/auditorias/2026-11-17/11-15_AUDITORIA_SISTEMA_CHECADOR_VS_GUIA_SEGURIDAD.md`.

---

## 2. Definiciones del sistema

| Prioridad | Pregunta | Explicación | Respuesta / Recomendación | Estado |
|---|---|---|---|---|
| 🔴 Alta | **TE-01** · ¿Cómo se registra "por qué sale" una persona? | El pedido lo menciona, pero el sistema solo guarda entrada, comida y salida | Oscar (30/11/2026): el motivo es el tipo de movimiento. El 02/12/2026 dijo que lo definiéramos nosotros: descanso con las teclas 5 y 6, cuenta como trabajado salvo el excedente, límite por turno y columnas propias | ✅ Resuelto 02/12/2026 |
| 🟡 Media | **TE-05** · ¿Quiénes usarán el sistema y qué puede hacer cada uno? | Necesario para SE-01 y SE-02 | Propuesta: administración (todo) y consulta (dashboard y kardex) | ⚠️ Parcial 23/11/2026 |

### 2.1 TE-01 · Cómo se resolvió

Oscar definió el "por qué sale" como el tipo de movimiento (30/11/2026) y dejó en nuestras manos las reglas del descanso (02/12/2026). Se programaron con las recomendaciones de P10 a P13.

| Qué | Cómo quedó |
|---|---|
| Movimientos | Entrada, salida, salida a comer, regreso de comer, salida a descanso y regreso de descanso |
| Detalle | `docs/parches/2026-12-02/18-48_descansos-y-validacion-de-turno.md` |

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
| 🔴 Alta | **TE-02** · ¿Quién redacta el aviso de privacidad y cómo se recaba el consentimiento para la huella? | La huella es un dato biométrico y el tipo de sangre un dato de salud (sensibles); RFC, CURP, NSS y foto son datos personales (LFPDPPP 2025) | Oscar (30/11/2026): lo redactamos nosotros. Borrador del aviso integral, el consentimiento por escrito y el aviso para la terminal listo el 30/11/2026 (documento compartido fuera del repositorio). Responsable: Francisco Omar Rodríguez López (Teracrom); contacto ARCO: Miguel Ángel Páramo Yáñez. Falta que Teracrom confirme la colonia del domicilio, el plazo de conservación (TE-08) y las transferencias (contador o nómina externa), y una revisión legal | ⚠️ Parcial 30/11/2026 |

### 3.1 TE-02 · Qué se resolvió y qué falta

Hecho: se decidió quién lo hace (nosotros, 30/11/2026) y se redactó el borrador con los datos del responsable.

| Qué | Cómo quedó |
|---|---|
| Aviso integral | Responsable, datos (sensibles marcados), finalidades con y sin consentimiento, transferencias, conservación, derechos ARCO y cambios |
| Consentimiento | Formato por escrito con Sí/No por dato: huella, rostro y tipo de sangre; alternativa si no autoriza |
| Aviso para la terminal | Versión corta para imprimir junto al checador |
| Dónde está | Documento compartido fuera del repositorio, porque lleva datos del responsable |

Falta: que Teracrom confirme la colonia (la Constancia de Situación Fiscal y el dato recibido no coinciden), el plazo de conservación (TE-08) y las transferencias, y una revisión legal. Mientras no se firme el consentimiento no se capturan huellas, rostros ni tipos de sangre reales.

---

## 4. Infraestructura

No hay.
