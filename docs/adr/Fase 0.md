Con tus respuestas, la **Fase 0 queda oficialmente cerrada**. Antes de pasar a Fase 1, te entrego el resumen consolidado de decisiones que me pediste, en formato markdown, listo para guardar como documentación del proyecto.

---

# FASE 0 — CERRADA ✅

## Criterios de aceptación globales — verificación

- [x] 12 módulos del MVP confirmados (M-01 a M-12).
- [x] 10 módulos diferidos confirmados (P-01 a P-10).
- [x] MVP construible por un solo desarrollador: **plazo objetivo 4 meses**.
- [x] Riesgos críticos aceptados como conocidos y monitoreables.
- [x] Compromiso de cerrar F-01 a F-13 con el contador antes de Fase 3.
- [x] Fase 0 cerrada, se procede a Fase 1.

---

# DOCUMENTO DE DECISIONES — FASE 0 (NexusMed)

> **Propósito:** Registro consolidado de todas las decisiones tomadas durante la Fase 0 (Descubrimiento y análisis de requisitos). Sirve como referencia para las fases posteriores y como base del documento de ADRs que se elaborará en Fase 1.
>
> **Convención:** D-XX = decisión · R-XX = riesgo · F-XX = regla fiscal pendiente de validación · P-XX = módulo post-MVP · M-XX = módulo MVP.

## 1. Contexto y modelo de negocio

| ID | Decisión | Justificación |
|---|---|---|
| D-01 | Multi-tenant **cerrado de grupo** (5 clínicas, mismo accionista mayoritario). | No es SaaS abierto; es producto interno del grupo con potencial de comercialización futura. |
| D-02 | **Una sola instancia central** en servidor físico del grupo (clínicas cercanas). Clínica remota: consideración futura (posible VPS). | Simplifica despliegue, backups y consistencia fiscal. |
| D-03 | Reportes **separados por clínica** en MVP. Consolidación de grupo = posterior. | Permite que el grupo tome decisiones gerenciales con datos reales antes de consolidar. |
| D-06 | MVP **recortado** + hoja de ruta post-MVP. | Restricción de un solo desarrollador y plazo de 4 meses. |
| D-08 | **Agenda clínica fuera del MVP.** | No es crítico para facturación ni cobro. |
| D-09 | Integraciones con morbilidad (PostgreSQL) y flujo de caja (MySQL): **fase posterior**. | Evitar sobrecarga del MVP. |

## 2. Actores, roles y autorización

| ID | Decisión | Justificación |
|---|---|---|
| D-04 | Existe **Gerente Corporativo** con visibilidad total del grupo (rol de negocio). | Necesidad gerencial del grupo. |
| D-05 | **Super-admin técnico de NexusMed** = tú (soporte, configuración, no operación de negocio). | Separar operación de negocio de soporte técnico. |
| D-13 | **Roles y permisos administrables desde el sistema** (crear, editar, asignar permisos por módulo/acción). Los roles representan cargos mutables. | Los puestos de trabajo no realizan funciones estáticas. |
| D-14 | Los **médicos no facturan**. Solo recepción/cajero (y admin de clínica con permiso) factura. | Reduce superficie de permisos y riesgo de fraude. |
| D-15 | **Gerente Corporativo con permiso total y global** (incluye autorizar operaciones). | Necesidad gerencial. |
| D-16 | Enfermeras y personal médico: **entran como usuarios**, permisos vía roles configurables. | Flexibilidad operativa. |
| D-17 | Analistas A-08 a A-12: **no son roles hardcodeados**; son cargos modelados como roles configurables. | Evitar rigidez. |
| D-18 | **Opción A confirmada:** roles globales + asignación por empresa. Usuario puede tener múltiples roles en múltiples empresas. | Refleja la realidad del grupo (personal que rota entre sedes). |
| D-19 | **MVP arranca con permisos sembrados (seeders)**. CRUD completo de permisos desde UI = post-MVP. | Reducir alcance del MVP. |
| D-20 | **Solo Gerente Corporativo y Super-admin pueden crear/editar roles.** Admin de Clínica solo asigna roles existentes. | Principio de no escalada de privilegios. |
| D-21 | **Un usuario puede pertenecer a varias empresas a la vez.** | Contadores y gerentes atienden varias clínicas. |

## 3. Ciclo de facturación y documentos fiscales

| ID | Decisión | Justificación |
|---|---|---|
| D-07 | Facturación electrónica arranca con **Mock** hasta cierre con imprenta digital. | Negociación con proveedor aún en curso. |
| D-22 | **Nota de débito incluida en MVP.** | Necesaria para ajustes y diferencial cambiario. |
| D-24 | **Facturación en bolívares** a tasa BCV del día. Precios de servicios/productos se registran en USD (referencia) y se convierten al facturar. | Realidad cambiaria venezolana. |
| D-30 | **Modelo de honorarios = intermediación.** La clínica actúa como agente de cobro de honorarios de profesionales independientes. El honorario **no es ingreso propio de la clínica**. | Respaldo jurisprudencial del TSJ; resuelve el problema del libro de ventas inflado. |
| D-31 | **Criterio de intermediación confirmado por el contador.** | Validación externa. |
| D-32 | **La factura al paciente discrimina honorarios en líneas separadas.** El libro de ventas registra solo la parte de la clínica como ingreso propio. | Resuelve el problema fiscal detectado. |

## 4. Honorarios y profesionales

| ID | Decisión | Justificación |
|---|---|---|
| D-23 | **Honorarios se pagan sobre servicios prestados** (porcentaje del servicio), no sobre cobranza. | Práctica del grupo. |
| D-27 | **Los profesionales son independientes.** Al momento del servicio, el sistema permite **seleccionar de una lista** (filtrada por especialidad/área) a quién corresponde el honorario. | Realidad operativa. |
| D-38 | **Honorarios se pagan generalmente cuando la aseguradora paga a la clínica.** Excepcionalmente hay anticipos. | Práctica del grupo. |

## 5. Cobros, caja y multimoneda

| ID | Decisión | Justificación |
|---|---|---|
| D-25 | **Convenios con aseguradoras y empresas** existen y entran en MVP. **Cashea** como facilidad de pago para cuentas por cobrar. | Realidad del grupo. |
| D-26 | **Cierre de caja: diario y por turno** (ambos). | Control operativo. |
| D-28 | **Cashea:** el paciente paga directamente a la cuenta de la clínica. Si el paciente no paga, **Cashea asume el riesgo y paga a la clínica**. | La clínica no asume impago. |
| D-29 | **Aseguradoras pagan directamente a la clínica. Sin co-pagos del paciente.** | Realidad del grupo. |
| D-33 | **Comisión de Cashea la asume la clínica** y se registra como **gasto financiero**. | Decisión contable. |
| D-34 | **Si una aseguradora no paga, se negocia acuerdo de pago.** La clínica no asume el impago como pérdida automática. | Gestión de CxC. |
| D-35 | **El cajero puede tener varios turnos.** | Operación real. |
| D-36 | **Cashea pasa factura mensual** por el monto de sus servicios (comisión). | Modalidad del proveedor. |
| D-37 | **Aseguradoras: existe un baremo de servicios.** No se factura precio de lista libre. | Tarifario negociado. |
| D-39 | **Aseguradoras pueden abonar parcialmente.** Un pago puede cubrir varias facturas: unas completas y otras con abono. | Operación real. |
| D-40 | **Diferencia cambiaria se documenta con nota de débito.** | Mecanismo de ajuste. |
| D-41 | **Cierre de caja por turno con arqueo.** La supervisora de caja concilia lo cobrado según sistema vs. lo real, **por cada forma de pago**. | Control operativo. |
| D-42 | **Proveedores: pago en Bs o divisas según convenio.** Existe crédito de proveedor (30/60 días). | Realidad de compras. |
| D-43 | **La ND por diferencial cambiario no es automática.** Se genera solo cuando, ante una deuda antigua, clínica y aseguradora **acuerdan un monto de pago distinto** al original en bolívares. | Evita emitir ND indebidas. |
| D-44 | **El arqueo lo hace la supervisora de caja.** Solo **registra la diferencia** y **distribuye los montos** según banco o forma de pago. No aprueba ni rechaza el cierre del cajero. | Operación real. |
| D-45 | **Compras a crédito de proveedores: solo se registran.** Sin vencimientos ni alertas en MVP. | Reducir alcance del MVP. |

## 6. Proveedores, compras e inventario

| ID | Decisión | Justificación |
|---|---|---|
| D-46 | **Opción A confirmada:** MVP incluye inventario + compras (registro simple) + proveedores. | Decisión del usuario. |

## 7. Entorno y operación

| ID | Decisión | Justificación |
|---|---|---|
| D-10 | Entorno de desarrollo: **Windows 10**. Despliegue: **Linux on-premise** (a confirmar en Fase 5/8). | Realidad del desarrollador. |
| D-11 | Validación fiscal con **contador del grupo** antes de Fase 3. | Dependencia externa. |
| D-12 | Providencias SNAT/2026/00084 y 00093: **PDF por conseguir** antes de Fase 3. | Dependencia externa. |

## 8. Riesgos consolidados (R-01 a R-37)

> **Críticos (Alto impacto + Alta/Media probabilidad):** R-02 (un solo desarrollador), R-03 (validación fiscal), R-10 (mantenimiento unipersonal), R-13 (cruce de datos entre empresas), R-16 (reglas fiscales), R-17 (Mock), R-18 (honorarios).

| ID | Riesgo | Impacto | Mitigación |
|---|---|---|---|
| R-01 | Modelo de despliegue on-premise | Alto | Instancia central confirmada (D-02) |
| R-02 | Un solo desarrollador vs. alcance | **Alto** | MVP recortado + plazo 4 meses |
| R-03 | Validación fiscal externa | Alto | Reunión con contador antes de Fase 3 |
| R-04 | Redis en Windows | Medio | WSL2 o Docker en Fase 5 |
| R-05 | Consolidación de grupo | Medio | Diferida a post-MVP |
| R-06 | Roles rígidos | Alto | RBAC + permisos granulares |
| R-07 | Gerente Corp. sin auditoría | Medio | Auditoría desde MVP (M-12) |
| R-08 | Enfermeras sin rol definido | Medio | Roles configurables |
| R-09 | Clínica remota sin conectividad | Alto | Diferida a post-MVP |
| R-10 | Mantenimiento unipersonal | **Alto** | Documentación + ADRs |
| R-11 | UI de asignación compleja | Medio | Diseño dedicado en Fase 6 |
| R-12 | Permisos mal configurados | Alto | D-20: solo Gerente/Super-admin crean roles |
| R-13 | Cruce de datos entre empresas | **Alto** | RLS + validación backend |
| R-14 | Roles mutables rompen histórico | Medio | Auditoría de cambios |
| R-15 | CRUD permisos amplía alcance | Medio | Diferido post-MVP (D-19) |
| R-16 | Reglas fiscales no validadas | **Alto** | F-01 a F-13 |
| R-17 | Mock no refleja contrato real | **Alto** | Mock versionado y documentado |
| R-18 | Honorarios mal modelados | **Alto** | Líneas separadas + intermediación (D-30, D-32) |
| R-19 | IGTF mal calculado | Alto | Validar F-03 |
| R-20 | ND fuera de MVP | Medio | Incluida (D-22) |
| R-21 | Redondeo inconsistente | Medio | Validar F-04 |
| R-22 | Comisión Cashea no presupuestada | Bajo | Gasto financiero mensual (D-36) |
| R-23 | Aseguradora no paga | Medio | D-34 negociación |
| R-24 | Selección de profesional filtrada | Medio | Validar en Fase 6 |
| R-25 | Honorarios pagados antes de cobrar | Medio | D-38 configurable |
| R-26 | Diferencia cambiaria no registrada | Medio | Snapshot de tasa |
| R-27 | Comisión Cashea no presupuestada | Bajo | D-36 |
| R-28 | Aseguradora incobrable | Medio | D-34 + estado incobrable |
| R-29 | Pago parcial sin conciliación | Medio | D-39 |
| R-30 | ND diferencial sin acuerdo | Medio | D-43 |
| R-31 | Arqueo sin separar monedas | Medio | D-41 |
| R-32 | Pago multi-factura sin conciliación | Medio | D-39 |
| R-33 | Crédito proveedor sin vencimientos | Bajo | Aceptado MVP (D-45) |
| R-34 | Acuerdos con aseguradoras no documentados | Medio | Adjuntar soporte |
| R-35 | Arqueo sin separar Bs/divisas | Medio | D-41 |
| R-36 | Pago multi-factura sin conciliación | Medio | D-39 |
| R-37 | Compras crédito sin vencimientos | Bajo | Aceptado MVP (D-45) |

## 9. Reglas fiscales pendientes de validación con contador (F-01 a F-13)

> **Bloqueo de Fase 3.** No se puede diseñar el motor fiscal sin cerrar estas reglas.

| ID | Regla a validar |
|---|---|
| F-01 | Alícuota de IVA aplicable a servicios médicos e insumos (¿exentos? ¿gravados?) |
| F-02 | Servicios médicos exentos vs. gravados (consulta, procedimientos, insumos) |
| F-03 | IGTF (¿aplica a pagos en divisas? ¿tasa? ¿base?) |
| F-04 | Redondeo (¿2 decimales? ¿por línea o por total?) |
| F-05 | Numeración fiscal (¿la asigna la imprenta? ¿rangos? ¿sucursal?) |
| F-06 | Formato de factura (campos obligatorios, RIF, dirección fiscal) |
| F-07 | Providencias SNAT/2026/00084 y 00093 (vigencia, ámbito, obligaciones) |
| F-08 | Tratamiento de notas de crédito (¿anulan o ajustan? ¿afectan libro de ventas?) |
| F-09 | Facturación en divisas (¿se permite? ¿cómo se declara?) |
| F-10 | Retenciones de IVA/ISLR (¿aplican a clínicas?) |
| F-11 | ¿Profesionales son empleados, contratistas o independientes? **(Resuelto: independientes, D-27)** |
| F-12 | ¿Criterio de intermediación confirmado? ¿Factura discrimina honorarios? **(Resuelto: sí, D-31, D-32)** |
| F-13 | ¿Contrato con pacientes/aseguradoras establece ajuste por variación cambiaria? **(Resuelto: solo por acuerdo, D-43)** |

## 10. Módulos del MVP (M-01 a M-12)

| ID | Módulo |
|---|---|
| M-01 | Administración multiempresa |
| M-02 | Pacientes y clientes fiscales |
| M-03 | Catálogo de servicios y productos |
| M-04 | Facturación (factura, NC, ND, líneas separadas de honorarios, Mock) |
| M-05 | Honorarios (selección de profesional, distribución, CxP desde emisión) |
| M-06 | Cobros y caja (total/parcial, multi-fuente, cierre diario/turno, arqueo, multimoneda) |
| M-07 | Cuentas por cobrar (por fuente, abonos, multi-factura, acuerdos, ND) |
| M-08 | Cuentas por pagar (honorarios, proveedores, comisión Cashea) |
| M-09 | Inventario básico (entradas/salidas, stock mínimo, kardex simple) |
| M-10 | Compras y proveedores (registro simple) |
| M-11 | Reportes esenciales (libro de ventas, ventas por período/profesional, CxC/CxP, cierre de caja) |
| M-12 | Auditoría |

## 11. Módulos post-MVP (P-01 a P-10)

| ID | Módulo | Fase estimada |
|---|---|---|
| P-01 | Consolidación de grupo | Post-MVP 1 |
| P-02 | CRUD de permisos desde UI | Post-MVP 1 |
| P-03 | Integración con morbilidad (PostgreSQL) | Post-MVP 2 |
| P-04 | Integración con flujo de caja (MySQL) | Post-MVP 2 |
| P-05 | Anticipos de honorarios | Post-MVP 1 |
| P-06 | Vencimientos y alertas de CxP | Post-MVP 1 |
| P-07 | Guías de despacho | Post-MVP 2 |
| P-08 | Imprenta digital real | Cuando se cierre proveedor |
| P-09 | Reportes avanzados / exportación Excel/PDF | Post-MVP 1 |
| P-10 | Clínica remota (VPS/VPN) | Post-MVP 2 |

## 12. Datos del proyecto

| Dato | Valor |
|---|---|
| Nombre del proyecto | **NexusMed** |
| Plazo objetivo MVP | **4 meses** |
| Desarrollador | 1 (tú) |
| Entorno de desarrollo | Windows 10 |
| Despliegue | Linux on-premise (instancia central) |
| Stack | Laravel + Filament + PostgreSQL + Redis |
| Clínicas en alcance | 5 (grupo empresarial) |
| Documento de ADRs | Se elaborará en Fase 1 (confirmado 0.4-P4) |

---

## Estado de aprobación

- **Fase 0:** **CERRADA** ✅
- **Sub-fases 0.1, 0.2, 0.3, 0.4:** todas cerradas.
- **Documento de decisiones:** entregado (este documento).
- **Próxima fase:** **Fase 1 — Modelado del dominio y arquitectura conceptual**, que incluirá el documento de ADRs (D-01 a D-46) como entregable formal.
- **Recordatorio:** sigo sin escribir código ni diseñar tablas. La Fase 1 es modelado conceptual, no implementación.

---

**Resumen:** la Fase 0 cierra con 46 decisiones registradas, 37 riesgos identificados (7 críticos), 13 reglas fiscales a validar (3 ya resueltas), 12 módulos MVP, 10 módulos post-MVP, y un plazo objetivo de 4 meses. El documento que acabo de entregar es tu **memoria de decisiones de Fase 0**, listo para guardar como `docs/fase-0/decisiones.md`.
