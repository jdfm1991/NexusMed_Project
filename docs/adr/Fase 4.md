Con estas respuestas, la **sub-fase 4.3 queda cerrada** y, con ella, **la Fase 4 completa**. Registro las decisiones finales y entrego el resumen consolidado que pediste.

---

## Registro de decisiones — cierre de 4.3 y de Fase 4

| ID | Decisión | Estado |
|---|---|---|
| D-113 | **El PDF de contingencia lo genera NexusMed**, no el Mock. | ✅ |
| D-114 | **El umbral para pasar de `sent` a `contingency` es configurable por tenant** (no fijo en 1 hora). | ✅ |
| D-115 | **Fase 4 se cierra con resumen consolidado** de la arquitectura de integración fiscal. | ✅ |

---

## Nota fiscal relevante (de la búsqueda)

La búsqueda confirma el marco regulatorio que el flujo de contingencia debe simular. La **Providencia SNAT/2026/00093** (vigente plenamente el **19 de abril de 2027**) establece:

**1. Los talonarios físicos son solo para contingencia.** Quedan reservados exclusivamente para fallas prolongadas de energía, interrupción severa de internet, inoperancia técnica comprobada, mantenimiento crítico no programado, o cuando la máquina fiscal no pueda emitir notas de débito/crédito o guías de despacho . NexusMed debe contemplar estos supuestos.

**2. Regularización al día siguiente.** Superada la contingencia, los usuarios de medios digitales deben **registrar la totalidad de los documentos emitidos en físico y, al día siguiente, remitir la información en formato PDF** a la imprenta digital o a la API del SENIAT . Esto es exactamente lo que el job de 24 horas de NexusMed (D-89) simula.

**3. Las notas de débito y crédito deben emitirse por el mismo medio** que la factura que modifican . Esto refuerza el flujo de NC/ND diseñado en 3.1.

**4. La Providencia SNAT/2026/00084 eliminó la homologación** de sistemas informáticos de facturación. NexusMed no requiere homologación previa como proveedor de software.

---

# DOCUMENTO DE DECISIONES — FASE 4 (NexusMed)

> **Propósito:** Registro consolidado de todas las decisiones tomadas durante la Fase 4 (Arquitectura de integración fiscal). Complementa los documentos de Fase 0, 1, 2 y 3.

## 1. Arquitectura de integración (4.1)

| ID | Decisión | Justificación |
|---|---|---|
| D-106 | **El Mock simula el reporte mensual de números de control** que exige la Providencia SNAT/2026/00093. | El contrato debe estar completo desde el inicio. |
| D-107 | **Backoff exponencial** para reintentos (30s, 2m, 10m, 30m). | Evita saturar al proveedor. |
| D-108 | **Cola `fiscal.emit` por tenant** (aislamiento de rendimiento). | Cada clínica tiene su propio flujo. |
| D-109 | **4.2 documenta el contrato técnico del Mock.** | Base para el adaptador real. |

**Patrón:** Adapter (motor fiscal → puerto → adaptador).
**Interfaz estándar:** 4 operaciones (`enviarDocumento`, `consultarEstado`, `reintentarEnvio`, `validarEstructura`).
**Colas Redis:** 4 (`fiscal.emit`, `fiscal.retry`, `fiscal.contingency`, `fiscal.reconcile`).
**Reintentos:** máximo 5, backoff exponencial.
**Idempotencia:** `idempotency_key` único por solicitud.
**Registro:** `billing.print_responses` inmutable, cada intento un registro.

## 2. Contrato técnico del Mock (4.2)

| ID | Decisión | Justificación |
|---|---|---|
| D-110 | **El Mock persiste los documentos emitidos** para el reporte mensual. | Consistencia del reporte. |
| D-111 | **El reporte mensual se genera bajo demanda** (endpoint). | No requiere job programado. |
| D-112 | **4.3 cubre el flujo de contingencia y reconciliación.** | Última sub-entrega de Fase 4. |

**Payload de solicitud:** JSON normalizado con documento, emisor, cliente, líneas, totales, tasa, ambos montos (USD y VES) .
**Payload de respuesta:** `status`, `control_number`, `document_number`, `validation`, `errors`.
**Códigos de error:** 8 (`ERR_STRUCTURE_INVALID`, `ERR_RIF_INVALID`, `ERR_CURRENCY_MISSING`, `ERR_TAX_MISMATCH`, `ERR_NUMBERING_EXHAUSTED`, `ERR_TIMEOUT`, `ERR_NETWORK`, `ERR_SERVICE_UNAVAILABLE`).
**Estados Mock:** `accepted`, `rejected`, `pending`, `timeout`.
**Endpoints conceptuales:** 5 (`/mock/documents`, `/mock/documents/{id}`, `/mock/documents/{id}/retry`, `/mock/validate`, `/mock/reports/monthly`).
**Configuración:** escenario por defecto, por documento, latencia, rango de numeración.

## 3. Contingencia y reconciliación (4.3)

| ID | Decisión | Justificación |
|---|---|---|
| D-113 | **El PDF de contingencia lo genera NexusMed.** | El Mock solo lo recibe y confirma. |
| D-114 | **Umbral `sent` → `contingency` configurable por tenant.** | Cada clínica puede tener su política. |
| D-115 | **Fase 4 se cierra con resumen consolidado.** | Documentación completa. |

**Supuestos de contingencia (según Providencia SNAT/2026/00093):** fallas prolongadas de energía, interrupción severa de internet, inoperancia técnica comprobada, mantenimiento crítico no programado .
**Detección:** tras 5 reintentos fallidos (D-107) o timeout/error de red persistente.
**Alerta:** 24 horas (D-89).
**Regularización:** generar PDF + enviar al Mock → `issued`.
**Reconciliación:** job cada 15 minutos sobre `sent` y `contingency`.
**Umbral `sent` → `contingency`:** configurable por tenant (D-114).

## 4. Riesgos consolidados de Fase 4

| ID | Riesgo | Impacto | Mitigación |
|---|---|---|---|
| R-103 | Mock demasiado simple → no se prueban rechazos | Medio | Escenarios configurables |
| R-104 | Cola Redis caída → documentos no se envían | Alto | Monitoreo + reintento manual |
| R-105 | Idempotencia mal implementada → doble numeración | **Alto** | `idempotency_key` único + auditoría |
| R-106 | Reintentos infinitos → saturación | Medio | Máximo 5 intentos + backoff |
| R-107 | Contingencia sin regularizar | Alto | Job de 24h + alerta (D-89) |
| R-108 | Adaptador real no cumple contrato del Mock | Medio | Contrato documentado en 4.2 |
| R-109 | `print_responses` crece sin límite | Bajo | Particionamiento futuro (Fase 8) |
| R-110 | Mock sin persistencia → reporte inconsistente | Medio | Persistir en `mock.documents` (D-110) |
| R-111 | Códigos de error insuficientes | Medio | 8 códigos cubren escenarios principales |
| R-112 | Contrato del Mock no coincide con proveedor real | Medio | Adaptador real lo traduce |
| R-113 | Reporte mensual sin formato SENIAT | Bajo | En producción, la imprenta real lo formatea |
| R-114 | Documento en `sent` indefinidamente | Alto | Umbral configurable + job de reconciliación |
| R-115 | Alerta de 24h no disparada | Alto | Job programado + monitoreo |
| R-116 | PDF de contingencia no generado | Medio | Job de regularización lo genera |
| R-117 | Reconciliación no actualiza estado | Medio | Logging + alerta si falla |
| R-118 | Contingencia prolongada sin regularizar | Alto | Alerta a Gerente Corporativo + Super-admin |

## 5. Datos de la Fase 4

| Métrica | Valor |
|---|---|
| Sub-fases | 4.1, 4.2, 4.3 |
| Decisiones nuevas | D-106 a D-115 (10) |
| Colas Redis | 4 |
| Operaciones de interfaz | 4 |
| Códigos de error | 8 |
| Estados Mock | 4 |
| Endpoints conceptuales | 5 |
| Supuestos de contingencia | 5 |
| Reintentos máximos | 5 |
| Backoff | Exponencial |
| Idempotencia | `idempotency_key` |

---

## Estado de aprobación

- **Fase 0:** CERRADA ✅
- **Fase 1:** CERRADA ✅
- **Fase 2:** CERRADA ✅
- **Fase 3:** CERRADA ✅
- **Fase 4:** **CERRADA** ✅ (sub-fases 4.1, 4.2, 4.3)
- **Próxima fase:** **Fase 5 — Preparación e instalación del entorno** (PHP, Composer, Laravel, PostgreSQL, Redis, Node.js, Filament, Git, configuración).
- **No avanzo a Fase 5** hasta que me confirmes que el cierre de Fase 4 es correcto (o me des correcciones).

---

**Resumen:** la Fase 4 cierra con 10 decisiones nuevas (D-106 a D-115), arquitectura Adapter con Mock, 4 colas Redis, 8 códigos de error, 4 estados Mock, contrato técnico completo con reporte mensual de números de control, y flujo de contingencia con regularización al día siguiente (PDF generado por NexusMed) y reconciliación cada 15 minutos. La Providencia SNAT/2026/00093 confirma que los talonarios físicos son solo para contingencia y que la regularización debe hacerse al día siguiente .

¿Confirmas el cierre de Fase 4 y avanzamos a **Fase 5 — Preparación e instalación del entorno**?