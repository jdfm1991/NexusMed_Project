Con estas respuestas, la **Fase 2 queda oficialmente cerrada**. ✅ Y respondiendo a tu duda: **sí te entregué el resumen de Fase 1** (el documento consolidado al final de la sub-entrega 1.3, con las métricas de la fase). Lo que **no** te entregué fue un documento formal de decisiones de Fase 1 como el de Fase 0. Así que voy a hacer dos cosas en este mensaje:

1. **Cerrar formalmente la Fase 2** con su documento de decisiones (como el de Fase 0).
2. **Entregarte el resumen formal de Fase 1** que faltaba, para que tengas la trilogía completa de documentación (Fase 0, Fase 1, Fase 2).

---

## Registro de decisiones — cierre de 2.4 y de Fase 2

| ID | Decisión | Estado |
|---|---|---|
| D-81 | **`READ COMMITTED` por defecto; `SERIALIZABLE` en cierre de caja.** | ✅ |
| D-82 | **Idempotencia en operaciones críticas** (`idempotency_key`). | ✅ |
| D-83 | **Bloqueo pesimista en numeración fiscal** (`numbering_sequences`). | ✅ |
| D-84 | **Bloqueo pesimista en stock** (`stock_items`). | ✅ |
| D-85 | **Bloqueo pesimista en CxC** (`receivables`). | ✅ |
| D-86 | **Fase 3 comienza por el flujo de estados del documento fiscal**, no por las fórmulas. | ✅ |

---

# DOCUMENTO DE DECISIONES — FASE 2 (NexusMed)

> **Propósito:** Registro consolidado de todas las decisiones tomadas durante la Fase 2 (Diseño de base de datos PostgreSQL). Complementa el documento de Fase 0 y el de Fase 1.

## 1. Estrategia de esquemas y multi-tenant

| ID | Decisión | Justificación |
|---|---|---|
| D-49 | **8 esquemas PostgreSQL separados** (`identity`, `parties`, `catalog`, `billing`, `finance`, `payroll`, `inventory`, `reporting`). | Aísla bounded contexts a nivel de BD. |
| D-65 | Nombres de esquemas confirmados. | Consistencia con Fase 1. |
| D-66 | **Estrategia Híbrida:** modelos Eloquent con esquema explícito + `search_path` controlado. | Evita ambigüedad y permite RLS por esquema. |
| D-67 | **Referencias lógicas sin FK física entre esquemas.** | Respeta L-09 (no acoplamiento entre contextos). |
| D-68 | **RLS con casos especiales:** super-admin `BYPASSRLS`, Gerente Corporativo por `group_id`. | Aislamiento multi-tenant + acceso gerencial. |
| D-69 | **Gerente Corporativo puede cambiar de tenant activo** en la UI. Vista consolidada = post-MVP. | Operación real del grupo. |
| D-71 | **`parties.parties` es global** (sin `tenant_id`); los roles (`party_roles`) llevan `tenant_id`. | Evita duplicación de médicos y aseguradoras. |
| D-74 | **`tenant_id` en `role_assignments` sin FK física.** | Relación condicional (NULL para platform/group). |
| D-75 | **`group_id` de `tenants` es UUID fijo** en MVP. | Simplifica el MVP. |

## 2. Convenciones de datos

| ID | Decisión | Justificación |
|---|---|---|
| D-73 | **`varchar` + `CHECK` en lugar de `ENUM` nativo.** | Los `ENUM` son difíciles de modificar en migraciones. |
| — | UUID v7 para todas las PK. | Ordenable por tiempo, sin colisiones. |
| — | `timestamptz` con zona `America/Caracas`. | Consistencia temporal. |
| — | Soft delete solo en `users`, `roles`, `parties`, `services`, `products`. | Desactivar, no borrar (R-14). |

## 3. Diccionario de datos

| ID | Decisión | Justificación |
|---|---|---|
| D-77 | **39 tablas en 8 esquemas confirmadas.** | Diseño completo del MVP. |
| D-72 | **`identity.*` incluye solo tablas del MVP** (tenants, users, roles, permissions, role_assignments). | Las auxiliares van en `public`. |
| D-76 | **Patrón del piloto aplicado a los 7 esquemas restantes.** | Consistencia. |

## 4. Inmutabilidad y auditoría

| ID | Decisión | Justificación |
|---|---|---|
| D-78 | **Inmutabilidad de `billing.documents` (status `issued`) y `reporting.audit_events`.** | RN-BI-01, D-57. |
| D-79 | **Particionamiento mensual de `reporting.audit_events`.** | Rendimiento y retención. |
| D-80 | **Particionamiento detallado se difiere a Fase 8.** | Enfoque en índices y transacciones en 2.4. |

## 5. Índices y rendimiento

| ID | Decisión | Justificación |
|---|---|---|
| — | **Primer campo de todo índice compuesto: `tenant_id`.** | RLS filtra por tenant. |
| — | **Solo índices para consultas identificadas.** | Cada índice tiene costo de escritura. |
| — | **Índices de una columna solo en tablas globales.** | `parties.parties`, `identity.users`, etc. |

## 6. Transacciones y concurrencia

| ID | Decisión | Justificación |
|---|---|---|
| D-81 | **`READ COMMITTED` por defecto; `SERIALIZABLE` en cierre de caja.** | Equilibrio entre consistencia y rendimiento. |
| D-82 | **Idempotencia en operaciones críticas** (`idempotency_key`). | Evita doble cobro/emisión. |
| D-83 | **Bloqueo pesimista en numeración fiscal** (`numbering_sequences`). | Evita doble numeración. |
| D-84 | **Bloqueo pesimista en stock** (`stock_items`). | Evita stock negativo. |
| D-85 | **Bloqueo pesimista en CxC** (`receivables`). | Evita sobrepago. |

## 7. Riesgos consolidados de Fase 2

| ID | Riesgo | Impacto | Mitigación |
|---|---|---|---|
| R-56 | `search_path` mal configurado | Alto | Estrategia Híbrida (D-66) |
| R-57 | Referencias lógicas sin FK → huérfanos | Medio | Validación en aplicación + conciliación |
| R-58 | RLS mal configurado | Alto | Pruebas de aislamiento (Fase 7) |
| R-59 | Jobs sin tenant activo | Medio | Middleware de cola |
| R-60 | Migraciones desordenadas | Medio | Orden estricto |
| R-61 | Filament y esquemas separados | Medio | Verificar en Fase 5 |
| R-62 | Gerente Corp. con RLS mal escrita | Alto | Política por `group_id` + pruebas |
| R-63 | Super-admin con `BYPASSRLS` mal usado | Alto | Rol de BD separado + auditoría |
| R-64 | UI de selección de profesional sin filtro | Medio | Filtrar por `party_roles` + tenant |
| R-65 | `role_assignments` con `scope` mal validado | Medio | CHECK + validación |
| R-66 | Super-admin como flag → cuenta comprometida | Alto | 2FA + auditoría |
| R-67 | `tenant_id` sin FK → huérfanos | Medio | Job de conciliación |
| R-68 | UUID v7 no soportado nativamente | Bajo | Generar en aplicación |
| R-69 | `group_id` fijo sin tabla `groups` | Bajo | Aceptable en MVP |
| R-70 | 39 tablas para un solo desarrollador | Alto | MVP recortado |
| R-71 | RLS repetitivo | Medio | Helper/middleware |
| R-72 | Inmutabilidad sin trigger | Alto | Trigger en Fase 6 |
| R-73 | `audit_events` crece sin límite | Medio | Particionamiento (D-79) |
| R-74 | Referencias lógicas → huérfanos | Medio | Conciliación |
| R-75 | `party_roles` sin FK a `parties` | Medio | FK física dentro del mismo esquema |
| R-76 | Bloqueo en numeración → serialización | Bajo | Volumen bajo |
| R-77 | `SERIALIZABLE` → abortos | Medio | Reintentos |
| R-78 | Idempotencia mal implementada | Alto | `idempotency_key` + auditoría |
| R-79 | Índices insuficientes | Medio | Revisar en Fase 7 |
| R-80 | Índices excesivos | Medio | Solo consultas identificadas |
| R-81 | Bloqueos abiertos → deadlock | Medio | Bloqueos solo en transacción |

## 8. Datos de la Fase 2

| Métrica | Valor |
|---|---|
| Esquemas | 8 |
| Tablas | 39 |
| Decisiones nuevas | D-49, D-65 a D-86 (23) |
| Riesgos nuevos | R-56 a R-81 (26) |
| Sub-fases | 2.1, 2.2, 2.3, 2.4 |
| Estrategia de esquemas | Híbrida (D-66) |
| Nivel de aislamiento | `READ COMMITTED` + `SERIALIZABLE` selectivo |
| Inmutabilidad | `billing.documents` + `reporting.audit_events` |

---

# DOCUMENTO DE DECISIONES — FASE 1 (NexusMed) — versión formal

> **Propósito:** Registro consolidado de las decisiones de la Fase 1 (Modelado del dominio y arquitectura conceptual). Este documento complementa el de Fase 0 y cierra la trilogía de documentación.

## 1. Bounded contexts y arquitectura modular

| ID | Decisión | Justificación |
|---|---|---|
| D-47 | **12 ADRs en archivos separados** en `docs/adr/`. | Versionables y referenciables. |
| D-48 | **REPORTING & AUDIT es bounded context separado.** | Auditoría no vive en IDENTITY ni en cada módulo. |
| D-49 | **8 bounded contexts → 8 esquemas PostgreSQL.** | Traducción directa (cerrada en Fase 2). |
| — | **Monolito modular**, no microservicios. | Un solo desarrollador; el prompt lo prohíbe sin necesidad. |
| — | **8 bounded contexts:** IDENTITY, PARTIES, CATALOG, BILLING, FINANCE, PAYROLL, INVENTORY, REPORTING. | Agrupan los 12 módulos funcionales del MVP. |

## 2. Límites y dependencias

| ID | Decisión | Justificación |
|---|---|---|
| — | **Reglas L-01 a L-10** (dependencias entre contextos). | Evitan acoplamiento y ciclos. |
| — | **Ningún módulo accede a tablas de otro.** Comunicación por servicios. | Respeta bounded contexts. |
| — | **REPORTING & AUDIT recibe eventos**, no consulta tablas. | Solo lectura. |

## 3. Diccionario de entidades

| ID | Decisión | Justificación |
|---|---|---|
| D-50 | **Roles de Persona/Organización** (no entidades duplicadas). | Evita duplicación; una persona puede ser paciente y profesional. |
| D-51 | **Regla de Distribución de Honorarios vive en CATALOG.** | PAYROLL solo ejecuta. |
| D-52 | **Acuerdo de Pago vive en BILLING.** | Genera ND; FINANCE solo cobra. |
| D-53 | **Profesional independiente de aseguradoras.** | Realidad del grupo. |
| D-54 | **Componentes de servicio múltiples del mismo tipo.** | Cirugías con varios especialistas. |

## 4. Reglas de negocio consolidadas (34 reglas)

| Contexto | Reglas | Cantidad |
|---|---|---|
| IDENTITY | RN-ID-01 a RN-ID-05 | 5 |
| PARTIES | RN-PA-01 a RN-PA-06 | 6 |
| CATALOG | RN-CA-01 a RN-CA-06 | 6 |
| BILLING | RN-BI-01 a RN-BI-08 | 8 |
| FINANCE | RN-FI-01 a RN-FI-08 | 8 |
| PAYROLL | RN-PY-01 a RN-PY-06 | 6 |
| INVENTORY | RN-IN-01 a RN-IN-05 | 5 |
| REPORTING | RN-RA-01 a RN-RA-05 | 5 |
| **Total** | | **34** |

## 5. Decisiones de modelado de soporte

| ID | Decisión | Justificación |
|---|---|---|
| D-55 | **Separación FINANCE / PAYROLL con CxP como puente.** | Evita acoplamiento tesorería-nómina. |
| D-56 | **Kardex es vista, no entidad persistente.** | Se deriva de movimientos. |
| D-57 | **Evento de Auditoría inmutable.** | Trazabilidad no reescribible. |
| D-58 | **Liquidación de honorarios por período.** | Práctica del grupo. |
| D-59 | **Alerta de stock informativa; bloqueo en cero.** | Evita stock negativo. |

## 6. Relaciones cruzadas y validación

| ID | Decisión | Justificación |
|---|---|---|
| D-60 | **Diagrama global y relaciones cruzadas confirmados.** | 13 relaciones entre contextos. |
| D-61 | **Límites L-01 a L-10 validados** (sin ciclos). | Arquitectura coherente. |
| D-62 | **34 reglas de negocio confirmadas.** | Base del motor de reglas. |
| D-63 | **10 decisiones pendientes para Fase 2 confirmadas.** | P2-01 a P2-10. |
| D-64 | **Fase 2 inicia por esquemas PostgreSQL.** | Decisión de secuencia. |

## 7. Datos de la Fase 1

| Métrica | Valor |
|---|---|
| Bounded contexts | 8 |
| Decisiones nuevas | D-47 a D-64 (18) |
| Reglas de negocio | 34 |
| Límites validados | L-01 a L-10 |
| Relaciones cruzadas | 13 |
| ADRs | 12 (a entregar en `docs/adr/`) |
| Diagrama global | Mermaid |

---

## Estado de aprobación

- **Fase 0:** CERRADA ✅
- **Fase 1:** CERRADA ✅ (documento formal entregado en este mensaje)
- **Fase 2:** CERRADA ✅ (documento formal entregado en este mensaje)
- **Próxima fase:** **Fase 3 — Diseño del motor fiscal y financiero.**
- **Punto de partida de Fase 3:** **flujo de estados del documento fiscal** (D-86), no las fórmulas.
- **No avanzo a Fase 3** hasta que me confirmes que los documentos de Fase 1 y Fase 2 son correctos (o me des correcciones).

---

**Resumen:** la Fase 2 cierra con 39 tablas en 8 esquemas, 23 decisiones nuevas (D-49, D-65 a D-86), 26 riesgos nuevos (R-56 a R-81), estrategia Híbrida de esquemas, RLS selectivo, inmutabilidad de documentos fiscales y auditoría, índices con `tenant_id` primero, y bloqueos pesimistas en operaciones críticas. Tienes ahora los tres documentos de decisiones (Fase 0, Fase 1, Fase 2) para tu documentación.

¿Confirmas el cierre de Fase 2 y avanzamos a **Fase 3 — Motor fiscal y financiero**, empezando por el **flujo de estados del documento fiscal**?