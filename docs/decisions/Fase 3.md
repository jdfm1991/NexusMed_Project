Con estas respuestas, la **sub-fase 3.4 queda cerrada** y, con ella, **la Fase 3 completa**. Registro las decisiones finales y entrego el resumen consolidado que pediste.

---

## Registro de decisiones — cierre de 3.4 y de Fase 3

| ID | Decisión | Estado |
|---|---|---|
| D-104 | **El canon de arrendamiento lo paga el médico por separado.** No se descuenta automáticamente de los honorarios. | ✅ |
| D-105 | **Fase 3 se cierra con un resumen consolidado** del motor fiscal y financiero. | ✅ |

---

# DOCUMENTO DE DECISIONES — FASE 3 (NexusMed)

> **Propósito:** Registro consolidado de todas las decisiones tomadas durante la Fase 3 (Diseño del motor fiscal y financiero). Complementa los documentos de Fase 0, 1 y 2.

## 1. Flujo de estados del documento fiscal (3.1)

| ID | Decisión | Justificación |
|---|---|---|
| D-86 | Fase 3 comienza por el flujo de estados, no por las fórmulas. | Decisión de secuencia. |
| D-87 | **El Cajero emite facturas directamente**, sin aprobación del Admin ni umbral de monto. | Operación real de mostrador. |
| D-88 | **NC de anulación total no revierte honorarios** (PAYROLL). El servicio se prestó. | Coherente con D-38. |
| D-89 | **Estado `contingency` tiene plazo máximo de 24 horas** para regularizar antes de alertar al Gerente Corporativo. | Control operativo. |

**Estados internos:** `draft`, `ready`, `sent`, `issued`, `voided`, `contingency`.
**Estados fiscales simulados (Mock):** `accepted`, `rejected`, `pending`, `timeout`.
**Inmutabilidad:** a partir de `issued` (RI-01 a RI-05).

## 2. Fórmulas de cálculo (3.2)

| ID | Decisión | Justificación |
|---|---|---|
| D-90 | 3.2 se entrega con Opción C (fórmulas cerradas + pendientes marcadas). | Transparencia sobre huecos fiscales. |
| D-91 | **Todas las fórmulas fiscales aprobadas** tras reunión con contadora. | Validación externa. |
| D-92 | **Servicios médico-asistenciales exentos de IVA.** | Ley de IVA Art. 19 numeral 5 ; confirmado por contadora. |
| D-93 | **IVA se genera sobre facturas administrativas** por honorarios. | Confirmado por contadora. |
| D-94 | **Arrendamiento de consultorios gravado con IVA.** | Confirmado por contadora. |
| D-95 | **Gastos administrativos gravados con IVA.** | Confirmado por contadora. |
| D-96 | **IGTF 3% sobre pagos en divisas.** | Confirmado por contadora; Decreto 4.972. |
| D-97 | **Motor fiscal distingue tres tipos de conceptos:** servicio médico (exento), concepto administrativo (gravado), arrendamiento (gravado). | Modelo mixto confirmado. |
| D-98 | **Alícuota de IVA confirmada: 16%** para conceptos gravados. | Confirmado por contadora. |
| D-99 | **Factura administrativa por honorarios se emite al médico**, no a la clínica. | Confirmado por contadora. |

**Fórmulas cerradas:**
- Conversión USD → VES: `monto_ves = monto_usd × tasa_bcv`
- Redondeo: half-up a 2 decimales, por línea
- Cálculo de línea: `ROUND(cantidad × precio_unitario_usd × tasa_bcv, 2)`

**Fórmulas aprobadas tras reunión:**
- IVA 16% sobre conceptos gravados (factura administrativa, arrendamiento, gastos administrativos)
- IGTF 3% sobre pagos en divisas (en FINANCE, no en BILLING)
- Servicios médicos: IVA 0% (exentos)

## 3. Flujo de honorarios y distribución (3.3)

| ID | Decisión | Justificación |
|---|---|---|
| D-100 | **Porcentaje de retención administrativa configurable por clínica (tenant).** | Práctica varía (7%-10%) . |
| D-101 | **La clínica define su propio porcentaje.** No es global para el grupo. | Autonomía por tenant. |
| RN-PY-07 | **NC de anulación total no revierte honorarios.** | D-88. |
| RN-PY-08 | **Al pagar honorario, se emite factura administrativa al médico** con IVA 16%. Neto = honorario − total factura administrativa. | D-99 + D-98. |

**Estados del honorario:** `pending` → `settled` → `paid`.
**Momento de emisión de factura administrativa:** al pagar (transición `settled` → `paid`).

## 4. Conceptos administrativos y arrendamiento (3.4)

| ID | Decisión | Justificación |
|---|---|---|
| D-102 | **Arrendamiento modelado como servicio en CATALOG** (`concept_type = 'lease'`) + tabla auxiliar `catalog.lease_contracts`. | Evita motor de facturación paralelo. |
| D-103 | **Factura administrativa vive en BILLING**, solicitada por PAYROLL. | Respeta L-05 y L-06. |
| D-104 | **El canon de arrendamiento lo paga el médico por separado.** No se descuenta de honorarios. | Operación real. |
| D-105 | **Fase 3 se cierra con resumen consolidado.** | Decisión de cierre. |

**Flujo de arrendamiento:** contrato activo → job mensual genera factura (canon + IVA 16%) → CxC con `source_type = 'professional'` → médico paga por separado.

## 5. Resumen consolidado del motor fiscal

| Concepto | ¿IVA? | Alícuota | Receptor | Módulo |
|---|---|---|---|---|
| Servicio médico-asistencial | ❌ Exento | 0% | Paciente/Aseguradora/Cashea | BILLING |
| Factura administrativa por honorarios | ✅ Gravado | 16% | **Médico** | BILLING (solicitada por PAYROLL) |
| Arrendamiento de consultorio | ✅ Gravado | 16% | **Médico** | BILLING |
| Gastos administrativos | ✅ Gravado | 16% | Según corresponda | BILLING |
| IGTF sobre pagos en divisas | ✅ 3% | 3% | Se aplica en **cobro** | FINANCE |

**Nota fiscal relevante (de la búsqueda):** la Providencia SNAT/2026/00093, vigente plenamente desde el **19 de abril de 2027**, establece que en operaciones pactadas en moneda extranjera la factura debe reflejar **tanto el monto en divisas como su equivalente en moneda nacional y el tipo de cambio aplicado** . Esto confirma que el snapshot fiscal de NexusMed (D-24) debe incluir tasa y monto en ambas monedas. Además, las notas de débito y crédito deben emitirse **por el mismo medio** que la factura original , lo que refuerza el diseño del flujo de NC/ND.

## 6. Riesgos consolidados de Fase 3

| ID | Riesgo | Impacto | Mitigación |
|---|---|---|---|
| R-82 | `contingency` sin regularizar | Alto | Job de 24 horas + alerta (D-89) |
| R-83 | Mock siempre `accepted` | Medio | Escenarios configurables en Fase 4 |
| R-84 | Inmutabilidad no aplicada en BD | Alto | Trigger/permisos en Fase 6 |
| R-85 | NC no revierte honorarios → descuadre | Medio | RN-PY-07 explícita |
| R-86 | Transiciones sin permisos | Alto | RBAC en cada transición |
| R-88 | Asumir exención total sin confirmar | Alto | D-92 confirmado por contadora |
| R-89 | No confirmar Sujeto Pasivo Especial | Alto | D-96 confirmado por contadora |
| R-90 | IGTF sobre factura en lugar de pago | Alto | IGTF en FINANCE, no en BILLING |
| R-91 | Redondeo inconsistente | Medio | Half-up por línea |
| R-92 | Tasa no registrada en snapshot | Alto | D-24 + snapshot fiscal |
| R-93 | Porcentaje retención mal configurado | Medio | Configurable por tenant (D-100) |
| R-94 | Factura administrativa no emitida | Alto | RN-PY-08 obligatoria |
| R-95 | Neto mal calculado | Medio | Fórmula única + snapshot |
| R-96 | Honorarios en NC sin documentar | Medio | RN-PY-07 |
| R-97 | Retención sin IVA | Alto | D-98: IVA 16% siempre |
| R-98 | Arrendamiento como servicio genérico | Medio | `concept_type = 'lease'` |
| R-99 | Factura administrativa no emitida | Alto | RN-PY-08 |
| R-100 | Arrendamiento sin contrato | Medio | `lease_contracts` con vigencia |
| R-101 | Productos con clasificación fiscal incorrecta | Alto | F-15: confirmar con contadora |
| R-102 | IVA 16% vs. 12% (discrepancia en fuentes) | Medio | Contadora confirmó 16% (D-98) |

## 7. Datos de la Fase 3

| Métrica | Valor |
|---|---|
| Sub-fases | 3.1, 3.2, 3.3, 3.4 |
| Decisiones nuevas | D-86 a D-105 (20) |
| Reglas de negocio nuevas | RN-PY-07, RN-PY-08 |
| Estados internos | 6 |
| Estados fiscales simulados | 4 |
| Fórmulas cerradas | 3 |
| Fórmulas aprobadas tras reunión | 4 |
| Conceptos gravados | 3 (factura administrativa, arrendamiento, gastos administrativos) |
| Conceptos exentos | 1 (servicio médico-asistencial) |
| Alícuota IVA | 16% |
| IGTF | 3% sobre divisas (en cobro) |

---

## Estado de aprobación

- **Fase 0:** CERRADA ✅
- **Fase 1:** CERRADA ✅
- **Fase 2:** CERRADA ✅
- **Fase 3:** **CERRADA** ✅ (sub-fases 3.1, 3.2, 3.3, 3.4)
- **Próxima fase:** **Fase 4 — Arquitectura de integración fiscal** (diseño del Mock, adaptadores, colas, idempotencia, contingencias).
- **No avanzo a Fase 4** hasta que me confirmes que el cierre de Fase 3 es correcto (o me des correcciones).

---

**Resumen:** la Fase 3 cierra con 20 decisiones nuevas (D-86 a D-105), 2 reglas de negocio nuevas (RN-PY-07, RN-PY-08), el motor fiscal consolidado (servicios médicos exentos, conceptos administrativos y arrendamiento gravados al 16%, IGTF 3% en cobros en divisas), el flujo de honorarios con factura administrativa al médico, y el flujo de arrendamiento como servicio en CATALOG. Tienes ahora los cuatro documentos de decisiones (Fase 0, 1, 2, 3) para tu documentación.

¿Confirmas el cierre de Fase 3 y avanzamos a **Fase 4 — Arquitectura de integración fiscal**?