# Descansos con las teclas 5 y 6, validación de turno por empleado y rostro oculto

> Parche · 02/12/2026 · Oscar: "lo hagamos nosotros" (P1, P10 a P13 y el botón de rostro), para que estén todas las funciones antes de ir a Teracrom el 03/12/2026.

---

## 1. Contexto / Causa

| Pedido o problema | Antes / Causa |
|---|---|
| TE-01: registrar salida y regreso de descanso | El sistema solo conocía entrada, comida y salida; las teclas 5 y 6 de la terminal se guardaban como "sin clasificar" |
| P10 a P13: reglas del descanso | Seguían abiertas; Oscar pidió que las decidiéramos nosotros. Se tomó la recomendación de la propuesta en cada una |
| P1 (nota 14): "validación de turnos por usuario con check obligatorio" | Sin respuesta; se tomó la opción B: un interruptor por empleado que decide si sus checadas se validan contra el turno |
| Rostro en la ventana de medios | Se mostraba un aviso con la clave interna del pendiente; el rostro no se puede dar de alta hasta que se firme el consentimiento |

---

## 2. Fix aplicado

### 2.1 Decisiones tomadas

| # | Decisión |
|---|---|
| P10 | El descanso se marca con las teclas 5 y 6 (`statusValue` 5 y 6, `overtimeIn` / `overtimeOut`). Como en la comida, el orden lo decide la hora: la 1.a checada de descanso es la salida y la 2.a el regreso, aunque se presione la tecla al revés |
| P11 | El descanso cuenta como tiempo trabajado (LFT art. 63 y 64). Solo se descuentan los minutos que pasan de lo permitido |
| P12 | Cada turno define cuántos descansos al día y cuántos minutos cada uno (por omisión 2 de 15). Un descanso de más cuenta completo como excedente y se marca como incidencia |
| P13 | Columnas propias en el kardex, el CSV y el Excel: "Descansos" (salida-regreso de cada uno) y "Descanso (min)" |
| P1 | Interruptor "Validar contra su turno" en la ficha (encendido por omisión). Apagado: no hay ventanas, retardos, salidas anticipadas ni tipos de evento; las horas se calculan por orden |

### 2.2 Cómo quedó

| Parte | Comportamiento |
|---|---|
| Checadas | Tipos nuevos `rest_out` y `rest_in`; la corrección manual también permite "Salida a descanso" y "Regreso de descanso" |
| Clasificación (`PunchClassifier`) | Empareja los descansos por hora (`pairRests()`); incidencias nuevas "Descanso de más" y "Descanso sin regreso" (jornada cerrada con un descanso abierto) |
| Resumen diario | `rests` (JSON con cada salida y regreso), `rest_minutes`, `rest_exceeded_minutes` y `rest_event_type_id`; estado nuevo "En Descanso" mientras el descanso está abierto |
| Catálogo de tipos de evento | Aplica también a "Descanso (minutos excedidos)": "Descanso en tiempo" y "Descanso excedido" |
| Turnos | Campos "Descansos al día" y "Minutos por descanso" en el formulario y columna "Descansos" en la tabla; cambiarlos recalcula los resúmenes |
| Dashboard | "En descanso: N" bajo "Empleados en planta"; quien está en descanso ya no cuenta como en planta |
| Kardex y Excel | Columnas "Descansos" y "Descanso (min)" (en el Excel son U y V, al final, para no mover las de Oscar); los eventos incluyen el del descanso |
| Empleados | Interruptor "Validar contra su turno"; cambiarlo queda en la bitácora y recalcula los últimos 31 días del empleado |
| Rostro | Se quitó el bloque de la ventana de medios; los avisos de medios biométricos ya no muestran la clave del pendiente, dicen que falta el consentimiento del aviso de privacidad |
| Prueba de la comida | `test_normalizes_inverted_break_punches_and_single_orphan_break_in` fallaba de noche porque la jornada ya había cerrado; ahora fija la hora a mediodía |

---

## 3. Archivos afectados

| Tipo | Archivos |
|---|---|
| Nuevos | `database/migrations/2026_12_02_000001_add_rest_breaks_and_shift_validation.php`, `tests/Feature/RestBreaksAndShiftValidationTest.php`, este documento |
| Modelos | `AttendanceLog`, `AttendanceLogCorrection`, `AttendanceEventType`, `DailySummary` (`restEventType()`, `restsLabel()`), `Employee`, `WorkShift` |
| Servicios | `HikvisionIsapiService` (`mapAttendanceStatus()`), `PunchClassifier`, `AttendanceCalculatorService`, `EventTypeClassifier`, `KardexExcelExportService` |
| Controladores | `DashboardController`, `EmployeeController`, `MarkingMethodController`, `ReportController`, `WorkShiftController`, `EmployeeFormRequest` |
| Vistas | `dashboard`, `employees/index`, `marking-methods/index`, `reports/kardex`, `shifts/index` |
| Pruebas | `tests/Feature/HikvisionSyncAndCalculatorTest.php` |

---

## 4. Pasos manuales

1. `git pull`
2. `php artisan migrate` (cambia los valores permitidos de `attendance_logs.event_type` y `daily_summaries.status` y agrega columnas).
3. `php artisan optimize:clear`
4. `npm run build` y Ctrl + F5.

Las checadas que ya se habían descargado con la tecla 5 o 6 siguen como "sin clasificar", porque la bitácora no se modifica. Si alguna era un descanso, se corrige a mano desde el kardex.

---

## 5. Cómo verificar

1. `php artisan test`: deben pasar las **161** (nuevas: las 9 de `RestBreaksAndShiftValidationTest`).
2. Turnos → Editar → poner 2 descansos de 15 minutos → Guardar: la tabla muestra "2 × 15 min".
3. En la terminal: entrada, tecla 5, esperar, tecla 6, salida. En el dashboard, entre la tecla 5 y la 6 aparece "En descanso: 1"; en el kardex, la columna "Descansos" muestra las dos horas.
4. Empleados → Editar → apagar "Validar contra su turno" → Guardar: en el kardex sus retardos de los últimos 31 días quedan en 0.
5. Empleados → Medios de marcaje: ya no aparece el bloque de reconocimiento facial.

---

## 6. Notas / deuda técnica

| Prioridad | Pendiente | Detalle |
|---|---|---|
| 🔴 Alta | Confirmar en la terminal real que las teclas 5 y 6 mandan `statusValue` 5 y 6 | Oscar lo prueba el 03/12/2026 en Teracrom. Si mandan otro valor, solo cambia `mapAttendanceStatus()` |
| 🟡 Media | Renombrar las teclas 5 y 6 en la terminal como "Salida a descanso" y "Regreso de descanso" | En la DS-K1T804AEF dicen "horas extra" por omisión |
| 🟡 Media | Confirmar con Teracrom P1, P11 y P12 | Se programaron con la recomendación de la propuesta; cambiar los valores no requiere código (turno y ficha del empleado) |
