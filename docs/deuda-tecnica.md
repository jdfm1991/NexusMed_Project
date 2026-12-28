# Deuda Técnica — NexusMed (post-Sprint 11)

> **Última actualización:** 2026-12-28
> **Sprints completados:** 1-11 (MVP + Ajustes de operación real)
> **Total deudas:** 54
> **Resueltas:** 14
> **Pendientes:** 40

## 1. RLS y multi-tenant

| ID | Deuda | Estado | Impacto | Acción futura |
|---|---|---|---|---|
| DT-01 | RLS desactivado en `reporting.audit_events` y `reporting.report_executions` (`rls_forzado = False`) | ⚠️ Pendiente | Medio | Activar `FORCE ROW LEVEL SECURITY` en Fase 8 |
| DT-02 | `TenantScope` establece `app.current_tenant_id` con `set_config(..., false)` (sesión) | ⚠️ Pendiente | Medio | Usar `SET LOCAL` dentro de transacción en Fase 7 |
| DT-03 | Super-admin no ve todos los datos sin seleccionar tenant | ⚠️ Pendiente | Bajo | Política RLS especial para Super-admin en post-MVP |
| DT-04 | RLS desactivado en `clinical` (`admissions`, `admission_charges`, `admission_diagnoses`) | ⚠️ Pendiente | Alto | Reactivar en Fase 7/8 |
| DT-05 | `catalog.currency_rates` es global sin RLS (correcto por diseño) | ✅ Resuelto | — | No aplica (tabla global) |
| DT-06 | `catalog.cie10_chapters` es global sin RLS (correcto por diseño) | ✅ Resuelto | — | No aplica (tabla global) |
| DT-07 | Permisos de `nexusmed_app` sobre `clinical` y `catalog.cie10_chapters` otorgados | ✅ Resuelto | — | No aplica |
| DT-08 | Permisos de `nexusmed_app` sobre secuencia `jobs_id_seq` otorgados | ✅ Resuelto | — | No aplica |
| DT-09 | Permisos de `nexusmed_app` sobre `catalog.currency_rates` otorgados | ✅ Resuelto | — | No aplica |

## 2. Facturación y Mock fiscal

| ID | Deuda | Estado | Impacto | Acción futura |
|---|---|---|---|---|
| DT-10 | Mock síncrono (no usa colas Redis) | ⚠️ Pendiente | Medio | Migrar a colas en post-MVP |
| DT-11 | Escenario `pending` se trata como rechazo | ⚠️ Pendiente | Bajo | Implementar flujo de espera y consulta en post-MVP |
| DT-12 | PDF de contingencia no se genera automáticamente | ⚠️ Pendiente | Medio | Job de regularización en Fase 8 |
| DT-13 | Reporte mensual de números de control no se envía al SENIAT | ⚠️ Pendiente | Bajo | Integración con imprenta real en post-MVP |
| DT-14 | No hay integración con imprenta digital real | ⚠️ Pendiente | Alto | Cuando se cierre proveedor |
| DT-15 | `ConvertAdmissionToInvoiceAction` usa `ExchangeRateService` (no permite tasa manual por excepción) | ⚠️ Pendiente | Medio | Refinar en post-MVP |
| DT-16 | `DocumentForm` carga tasa automática al crear, pero al editar un borrador ya guardado, la tasa no se actualiza automáticamente | ⚠️ Pendiente | Medio | Refinar en post-MVP |

## 3. Finanzas

| ID | Deuda | Estado | Impacto | Acción futura |
|---|---|---|---|---|
| DT-17 | Pago multi-factura se hace con llamadas múltiples, no con `batch_id` | ⚠️ Pendiente | Medio | Refinar en post-MVP |
| DT-18 | Tasa de cambio en pagos usa 550 por defecto en algunos lugares | ⚠️ Pendiente | Medio | Usar tasa BCV del día en post-MVP (ya hay `ExchangeRateService`, falta integrarlo en todos los lugares) |
| DT-19 | `AuditCashSessionAction` no valida que el usuario sea supervisora | ⚠️ Pendiente | Medio | Implementar permisos en Fase 7 |
| DT-20 | `PaySettlementAction` paga la `Payable` inmediatamente | ⚠️ Pendiente | Medio | Pago diferido en post-MVP |
| DT-21 | `ReceivableResource` no tiene acción "Cobrar" con pago multi-factura | ⚠️ Pendiente | Medio | Post-MVP |
| DT-22 | CxP no tiene vencimientos ni alertas | ⚠️ Pendiente | Bajo | Post-MVP |
| DT-23 | Compras a crédito sin control de vencimientos | ⚠️ Pendiente | Bajo | Aceptado MVP |

## 4. Inventario

| ID | Deuda | Estado | Impacto | Acción futura |
|---|---|---|---|---|
| DT-24 | Ajuste de inventario con signo manual en Filament | ⚠️ Pendiente | Medio | Refinar en post-MVP |
| DT-25 | Kardex solo muestra movimientos, no saldo acumulado | ⚠️ Pendiente | Medio | Agregar columna de saldo corrido en post-MVP |
| DT-26 | Compras en `draft` no se pueden eliminar desde la UI | ⚠️ Pendiente | Bajo | Post-MVP |

## 5. Reportes y auditoría

| ID | Deuda | Estado | Impacto | Acción futura |
|---|---|---|---|---|
| DT-27 | Particiones de `audit_events` solo cubren 12 meses | ⚠️ Pendiente | Medio | Job programado para crear particiones futuras en Fase 8 |
| DT-28 | `ReportResource` no permite descargar el JSON desde la UI | ⚠️ Pendiente | Medio | Acción "Descargar" en post-MVP |
| DT-29 | `SalesBookService` no exporta a CSV/PDF con formato SENIAT | ⚠️ Pendiente | Medio | Exportación con formato del contador en post-MVP |
| DT-30 | `CashClosingService` requiere sesión `audited` | ✅ Resuelto | — | Correcto por diseño |
| DT-31 | `MorbidityReportService` con `birth_date` null → grupo "Desconocido" | ✅ Resuelto | — | Aceptable |
| DT-32 | `cie10_chapters` solo tiene los 21 capítulos, no los códigos específicos | ⚠️ Pendiente | Medio | Post-MVP (catálogo completo CIE-10) |
| DT-33 | El reporte de morbilidad no incluye el diagnóstico específico (solo capítulo) | ⚠️ Pendiente | Medio | Post-MVP (códigos específicos CIE-10) |

## 6. UI y experiencia

| ID | Deuda | Estado | Impacto | Acción futura |
|---|---|---|---|---|
| DT-34 | Diseño visual del módulo de facturación es difícil de entender | ⚠️ Pendiente | Medio | Post-MVP (nota del usuario) |
| DT-35 | `SettlementResource` sin gestión visual de `SettlementItem` | ⚠️ Pendiente | Medio | Post-MVP |
| DT-36 | Indicador de tenant en barra superior diferido | ⚠️ Pendiente | Bajo | Post-MVP |
| DT-37 | `RoleAssignmentResource` y `PartyRoleResource` sin filtros avanzados | ⚠️ Pendiente | Bajo | Post-MVP |
| DT-38 | `concept_type` derivado en edición (no persiste) | ✅ Resuelto | — | Correcto por diseño |
| DT-39 | Repeater reactivo en `DocumentForm` | ✅ Resuelto | — | Correcto por diseño |
| DT-40 | Tasa automática en `DocumentForm` | ✅ Resuelto | — | Correcto por diseño |

## 7. Integraciones futuras

| ID | Deuda | Estado | Impacto | Acción futura |
|---|---|---|---|---|
| DT-41 | Integración con morbilidad (PostgreSQL) | ⚠️ Pendiente | Medio | Post-MVP 2 |
| DT-42 | Integración con flujo de caja (MySQL) | ⚠️ Pendiente | Medio | Post-MVP 2 |
| DT-43 | Clínica remota (VPS/VPN) | ⚠️ Pendiente | Alto | Post-MVP 2 |
| DT-44 | Consolidación de grupo (reportes consolidados) | ⚠️ Pendiente | Medio | Post-MVP 1 |

## 8. Tasa de cambio (nuevo módulo)

| ID | Deuda | Estado | Impacto | Acción futura |
|---|---|---|---|---|
| DT-45 | `BcvScrapingService` depende de la estructura HTML del BCV (puede cambiar) | ⚠️ Pendiente | Medio | Monitoreo + fallback a tasa manual |
| DT-46 | `ExchangeRateService` cachea 5 minutos; si la tasa cambia en ese período, no se refleja hasta que expire la caché | ⚠️ Pendiente | Medio | Aceptable para MVP; considerar TTL más corto en post-MVP |
| DT-47 | No hay notificación cuando el scraping del BCV falla | ⚠️ Pendiente | Medio | Alerta al Super-admin en Fase 8 |
| DT-48 | `currency_rates` no tiene validación de que la tasa sea razonable (ej. > 0 y < 1.000.000) | ⚠️ Pendiente | Bajo | Validación en `BcvScrapingService` en post-MVP |

## 9. Ingreso del paciente (nuevo módulo)

| ID | Deuda | Estado | Impacto | Acción futura |
|---|---|---|---|---|
| DT-49 | `admission_charges` no genera honorarios hasta que se convierte en factura | ✅ Resuelto | — | Correcto por diseño |
| DT-50 | `ConvertAdmissionToInvoiceAction` no permite elegir cliente fiscal distinto del paciente | ⚠️ Pendiente | Medio | Refinar en post-MVP (aseguradora/empresa como cliente fiscal) |
| DT-51 | `Admission` no tiene validación de que el paciente tenga rol `patient` activo | ⚠️ Pendiente | Bajo | Validar en `CreateAdmission` en post-MVP |
| DT-52 | `treating_professional_party_id` es nullable (no obligatorio) | ✅ Resuelto | — | Correcto por diseño |
| DT-53 | `patient_party_id` y `admission_number` en `billing.documents` son nullable | ✅ Resuelto | — | Correcto por diseño |
| DT-54 | `birth_date` y `sex` en `parties.parties` son nullable | ✅ Resuelto | — | Correcto por diseño |

---

## Resumen de estado

| Categoría | Total | Resueltas | Pendientes |
|---|---|---|---|
| RLS y multi-tenant | 9 | 4 | 5 |
| Facturación y Mock | 7 | 0 | 7 |
| Finanzas | 7 | 0 | 7 |
| Inventario | 3 | 0 | 3 |
| Reportes y auditoría | 7 | 3 | 4 |
| UI y experiencia | 7 | 3 | 4 |
| Integraciones futuras | 4 | 0 | 4 |
| Tasa de cambio | 4 | 0 | 4 |
| Ingreso del paciente | 6 | 4 | 2 |
| **Total** | **54** | **14** | **40** |

## Deudas críticas para Fase 7

| ID | Deuda | Impacto | Fase |
|---|---|---|---|
| DT-01 | RLS sin `FORCE` en `reporting` | Medio | Fase 8 |
| DT-02 | `TenantScope` usa `set_config(..., false)` | Medio | Fase 7 |
| DT-04 | RLS desactivado en `clinical` | Alto | Fase 7 |
| DT-19 | `AuditCashSessionAction` no valida supervisora | Medio | Fase 7 |
| DT-46 | Caché de 5 minutos en `ExchangeRateService` | Medio | Post-MVP |

## Notas

- Las deudas **DT-05, DT-06, DT-07, DT-08, DT-09, DT-30, DT-31, DT-38, DT-39, DT-40, DT-49, DT-52, DT-53, DT-54** se resolvieron durante el Sprint 11 y se marcan como ✅.
- Las deudas **DT-01, DT-02, DT-04, DT-19, DT-46** son críticas y se abordarán en Fase 7 (Pruebas y aseguramiento de calidad) o Fase 8 (Despliegue).
- El resto de deudas quedan para post-MVP.