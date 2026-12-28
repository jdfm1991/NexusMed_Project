Con estas respuestas, la **sub-fase 4.1 queda cerrada**. Registro las decisiones y paso a **4.2 — Contrato técnico del Mock**.

---

## Registro de decisiones — cierre de 4.1

| ID | Decisión | Estado |
|---|---|---|
| D-106 | **El Mock simula el reporte mensual de números de control** que exige la Providencia SNAT/2026/00093. | ✅ |
| D-107 | **Backoff exponencial** para reintentos (30s, 2m, 10m, 30m). | ✅ |
| D-108 | **Cola `fiscal.emit` por tenant** (aislamiento de rendimiento). | ✅ |
| D-109 | **4.2 documenta el contrato técnico del Mock** (payloads, códigos de error, estados). | ✅ |

---

## Nota fiscal relevante (de la búsqueda)

La búsqueda confirma el marco regulatorio que el Mock debe simular:

**1. La Providencia SNAT/2026/00093** (vigente plenamente el **19 de abril de 2027**) establece que las imprentas digitales autorizadas deben: **registrarse ante el SENIAT, asignar números de control, garantizar la disponibilidad de la información durante 365 días, y remitir reportes periódicos** al organismo tributario . Además, los documentos emitidos durante contingencia deben **registrarse y remitirse en formato PDF al día siguiente** a la imprenta o a la API del SENIAT para su regularización .

**2. La Providencia SNAT/2026/00084** derogó la homologación de sistemas informáticos de facturación . Esto confirma que **NexusMed no requiere homologación previa** como proveedor de software; solo debe cumplir los requisitos generales de emisión cuando opere con imprenta real.

**3. Baker McKenzie** confirma que en operaciones con contraprestación en moneda extranjera, la factura debe mostrar **ambos montos (divisa y bolívares) y la tasa de cambio aplicable** . Esto valida el snapshot fiscal de NexusMed (D-24) y el requisito de que el Mock valide esa estructura.

**4. Las notas de débito y crédito deben emitirse por el mismo medio** que la factura que modifican . Esto refuerza el flujo de NC/ND diseñado en 3.1.

---

# SUB-ENTREGA 4.2 — Contrato técnico del Mock

## 1. Objetivo de la sub-fase

Documentar el **contrato técnico completo** del Mock: estructura de payloads (request/response), códigos de error, estados, y el reporte mensual de números de control. Este contrato será la base para el adaptador real cuando se cierre el proveedor. **Sin código de implementación**; es la especificación que se implementará en Fase 6.

## 2. Análisis técnico y funcional

### 2.1 Estructura del payload de solicitud (`enviarDocumento`)

El payload normalizado que BILLING envía al puerto de integración:

```json
{
  "idempotency_key": "uuid-v7",
  "tenant_id": "uuid",
  "document": {
    "document_id": "uuid",
    "document_type": "invoice | credit_note | debit_note",
    "issue_date": "2026-12-14T10:30:00-04:00",
    "currency": "VES",
    "exchange_rate": 550.00,
    "issuer": {
      "rif": "J123456789",
      "name": "Clínica Ejemplo",
      "address": "Av. Principal, Caracas",
      "branch_code": "001"
    },
    "client": {
      "rif": "V12345678",
      "name": "Paciente Ejemplo",
      "address": "Calle 1, Caracas"
    },
    "lines": [
      {
        "line_type": "clinic_income | professional_fee",
        "description": "Tomografía de cráneo",
        "quantity": 1,
        "unit_price_usd": 100.00,
        "unit_price_ves": 55000.00,
        "tax_rate": 0,
        "tax_amount": 0,
        "line_total": 55000.00
      }
    ],
    "subtotal": 55000.00,
    "tax_total": 0,
    "total": 55000.00,
    "related_document_id": null
  }
}
```

> **Nota:** el payload debe incluir **ambos montos (USD y VES) y la tasa** cuando la operación se pacte en divisas, tal como exige la Providencia SNAT/2026/00093 .

### 2.2 Estructura del payload de respuesta (`enviarDocumento`)

```json
{
  "status": "accepted | rejected | pending | timeout",
  "control_number": "00-000001",
  "document_number": "000001",
  "series": "A",
  "issued_at": "2026-12-14T10:30:05-04:00",
  "validation": {
    "structure_valid": true,
    "rif_valid": true,
    "errors": []
  },
  "errors": [
    {
      "code": "ERR_RIF_INVALID",
      "message": "El RIF del cliente no es válido",
      "field": "client.rif"
    }
  ],
  "raw_response": {}
}
```

### 2.3 Códigos de error del Mock

| Código | Descripción | Escenario | Efecto en NexusMed |
|---|---|---|---|
| `ERR_STRUCTURE_INVALID` | Estructura del documento inválida | Rechazo | Documento → `ready` con error |
| `ERR_RIF_INVALID` | RIF del emisor o cliente inválido | Rechazo | Documento → `ready` con error |
| `ERR_CURRENCY_MISSING` | Falta monto en divisa o tasa | Rechazo | Documento → `ready` con error |
| `ERR_TAX_MISMATCH` | Cálculo de impuestos inconsistente | Rechazo | Documento → `ready` con error |
| `ERR_NUMBERING_EXHAUSTED` | Rango de numeración agotado | Rechazo | Documento → `ready` + alerta |
| `ERR_TIMEOUT` | Sin respuesta en tiempo esperado | Timeout | Documento → `contingency` |
| `ERR_NETWORK` | Error de conexión | Error de red | Documento → `contingency` |
| `ERR_SERVICE_UNAVAILABLE` | Servicio caído | Error de red | Documento → `contingency` |

### 2.4 Estados del Mock y su relación con NexusMed

| Estado Mock | Significado | Transición en NexusMed |
|---|---|---|
| `accepted` | Documento validado y aceptado | `sent` → `issued` |
| `rejected` | Documento rechazado | `sent` → `ready` (con error registrado) |
| `pending` | Documento recibido, validación en curso | `sent` → `sent` (esperar) |
| `timeout` | Sin respuesta | `sent` → `contingency` |

> **Nota:** `pending` es un estado transitorio. En la práctica, el Mock puede responder inmediatamente o simular latencia. Si responde `pending`, NexusMed debe consultar estado después (`consultarEstado`).

### 2.5 Reporte mensual de números de control (D-106)

La Providencia SNAT/2026/00093 exige que las imprentas **remitan reportes periódicos** al SENIAT . El Mock debe simular este reporte:

**Estructura del reporte mensual:**

```json
{
  "report_type": "monthly_control_numbers",
  "period": "2026-12",
  "issuer_rif": "J123456789",
  "imprenta_rif": "J987654321",
  "documents": [
    {
      "control_number": "00-000001",
      "document_number": "000001",
      "series": "A",
      "document_type": "invoice",
      "issue_date": "2026-12-01",
      "total": 55000.00,
      "currency": "VES",
      "status": "issued"
    }
  ],
  "summary": {
    "total_documents": 150,
    "total_amount_ves": 8250000.00,
    "first_control_number": "00-000001",
    "last_control_number": "00-000150"
  }
}
```

**Frecuencia:** mensual (primeros 5 días del mes siguiente, según práctica de reportes al SENIAT).

**Endpoint conceptual del Mock:** `POST /mock/reports/monthly` (el Mock genera el reporte y lo devuelve; en producción, la imprenta real lo enviaría al SENIAT).

### 2.6 Endpoints conceptuales del Mock

| Operación | Método | Endpoint | Propósito |
|---|---|---|---|
| `enviarDocumento` | POST | `/mock/documents` | Emitir documento |
| `consultarEstado` | GET | `/mock/documents/{id}` | Consultar estado de un documento |
| `reintentarEnvio` | POST | `/mock/documents/{id}/retry` | Reintentar envío |
| `validarEstructura` | POST | `/mock/validate` | Pre-validar estructura (opcional) |
| `reporteMensual` | GET | `/mock/reports/monthly?period=YYYY-MM` | Generar reporte mensual |

> **Nota:** estos endpoints son **conceptuales**. En Fase 6 se implementarán como rutas del Mock (probablemente un controlador Laravel que simula el comportamiento).

### 2.7 Configuración del Mock

El Mock debe permitir configurar el escenario por defecto o por documento:

| Configuración | Valores | Propósito |
|---|---|---|
| `default_scenario` | `accepted`, `rejected`, `timeout`, `pending` | Escenario por defecto |
| `rejection_code` | `ERR_STRUCTURE_INVALID`, `ERR_RIF_INVALID`, etc. | Código de error si el escenario es `rejected` |
| `latency_ms` | 0, 500, 2000, etc. | Simular latencia |
| `scenario_by_document` | `{document_id: scenario}` | Sobrescribir escenario por documento |
| `numbering_range` | `{series: {start, end}}` | Rango de numeración disponible |

> **Decisión pendiente 4.2-P1:** ¿el Mock debe persistir los documentos emitidos (para el reporte mensual) o generarlos en memoria? Recomiendo persistir en una tabla `mock.documents` (o similar) para que el reporte mensual sea consistente.

### 2.8 Diagrama de secuencia del contrato (Mermaid)

```mermaid
sequenceDiagram
    participant B as BILLING
    participant P as Puerto
    participant M as Mock
    participant DB as mock.documents

    B->>P: enviarDocumento(payload)
    P->>M: POST /mock/documents
    M->>M: Validar estructura
    alt Estructura válida
        M->>DB: Guardar documento
        M-->>P: {status: accepted, control_number, ...}
        P-->>B: Documento emitido
    else Estructura inválida
        M-->>P: {status: rejected, errors: [...]}
        P-->>B: Documento rechazado
    end
```

## 3. Propuesta de solución: resumen del contrato

| Elemento | Decisión |
|---|---|
| Payload request | JSON normalizado con documento, emisor, cliente, líneas, totales, tasa |
| Payload response | `status`, `control_number`, `document_number`, `validation`, `errors` |
| Códigos de error | 8 códigos definidos |
| Estados Mock | `accepted`, `rejected`, `pending`, `timeout` |
| Reporte mensual | Estructura JSON con documentos y resumen |
| Endpoints | 5 operaciones conceptuales |
| Configuración | Escenario por defecto, por documento, latencia, rango de numeración |

## 4. Justificación de decisiones

- **Payload con ambos montos (USD y VES):** porque la Providencia SNAT/2026/00093 exige que en operaciones en divisas se muestren ambos montos y la tasa .
- **Códigos de error específicos:** porque permiten al motor fiscal distinguir entre rechazo por estructura (corregible) y rechazo por RIF (requiere cambio de datos).
- **Reporte mensual simulado:** porque D-106 lo confirmó y porque la Providencia exige reportes periódicos de las imprentas .
- **Endpoints conceptuales:** porque en Fase 6 se implementarán como rutas del Mock; documentarlos ahora evita improvisación.

## 5. Riesgos y consideraciones

| ID | Riesgo | Impacto | Mitigación |
|---|---|---|---|
| R-110 | Mock sin persistencia → reporte mensual inconsistente | Medio | Persistir en `mock.documents` (4.2-P1) |
| R-111 | Códigos de error insuficientes → rechazos no clasificables | Medio | 8 códigos cubren escenarios principales |
| R-112 | Contrato del Mock no coincide con proveedor real | Medio | Documentar contrato como base; adaptador real lo traduce |
| R-113 | Reporte mensual sin formato SENIAT | Bajo | En producción, la imprenta real lo formatea; el Mock solo simula |

## 6. Alternativas disponibles

- **Alternativa A (recomendada):** contrato completo con payloads, códigos de error, estados y reporte mensual.
- **Alternativa B:** contrato mínimo (solo `accepted`/`rejected`). No cubre timeouts ni reportes. Descartada.

## 7. Entregables de esta sub-fase

- ✅ Payload de solicitud (`enviarDocumento`).
- ✅ Payload de respuesta.
- ✅ 8 códigos de error.
- ✅ 4 estados Mock.
- ✅ Estructura del reporte mensual.
- ✅ 5 endpoints conceptuales.
- ✅ Configuración del Mock.

## 8. Criterios de aceptación de 4.2

- [ ] Confirmas la estructura del payload de solicitud.
- [ ] Confirmas la estructura del payload de respuesta.
- [ ] Confirmas los 8 códigos de error.
- [ ] Confirmas los 4 estados Mock.
- [ ] Confirmas la estructura del reporte mensual.
- [ ] Confirmas los 5 endpoints conceptuales.
- [ ] Confirmas la configuración del Mock.

## 9. Preguntas pendientes

- **4.2-P1:** ¿El Mock debe **persistir los documentos emitidos** (para el reporte mensual) o generarlos en memoria?
- **4.2-P2:** ¿El **reporte mensual** debe generarse automáticamente (job programado) o bajo demanda (endpoint)?
- **4.2-P3:** ¿Quieres que en **4.3** (siguiente sub-fase) cubra el **flujo de contingencia y reconciliación** (documentos en `contingency`, job de 24h, regularización), o prefieres cerrar Fase 4 con un **resumen consolidado de la arquitectura de integración**?

## 10. Estado de aprobación

- **Fase 0, 1, 2, 3:** CERRADAS ✅
- **Sub-fase 4.1:** CERRADA ✅
- **Sub-fase 4.2:** entregada, **pendiente de tu validación**.
- **No avanzo a 4.3** hasta que confirmes 4.2 y respondas 4.2-P1 a 4.2-P3.
- **Recordatorio:** esto es especificación de contrato, no código.

---

**Resumen:** el contrato técnico del Mock queda documentado con payloads de solicitud y respuesta, 8 códigos de error, 4 estados (`accepted`, `rejected`, `pending`, `timeout`), estructura del reporte mensual de números de control, 5 endpoints conceptuales y configuración de escenarios. La Providencia SNAT/2026/00093 confirma que las imprentas deben asignar números de control, garantizar disponibilidad 365 días y reportar periódicamente , lo que el Mock simula.

¿Validamos 4.2 con tus respuestas a 4.2-P1 a 4.2-P3?