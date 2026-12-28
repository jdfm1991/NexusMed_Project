# Deuda Técnica — NexusMed (Post-MVP)

## 1. RLS y multi-tenant

| ID | Deuda | Impacto | Acción futura |
|---|---|---|---|
| DT-01 | RLS desactivado en `reporting.audit_events` y `reporting.report_executions` (`rls_forzado = False`) | Medio | Activar `FORCE ROW LEVEL SECURITY` en Fase 8 |
| DT-02 | `TenantScope` establece `app.current_tenant_id` con `set_config(..., false)` (sesión) | Medio | Usar `SET LOCAL` dentro de transacción en Fase 7 |
| DT-03 | Super-admin no ve todos los datos sin seleccionar tenant | Bajo | Política RLS especial para Super-admin en post-MVP |

## 2. Facturación y Mock fiscal

| ID | Deuda | Impacto | Acción futura |
|---|---|---|---|
| DT-04 | Mock síncrono (no usa colas Redis) | Medio | Migrar a colas en post-MVP |
| DT-05 | Escenario `pending` se trata como rechazo | Bajo | Implementar flujo de espera y consulta en post-MVP |
| DT-06 | PDF de contingencia no se genera automáticamente | Medio | Job de regularización en Fase 8 |
| DT-07 | Reporte mensual de números de control no se envía al SENIAT | Bajo | Integración con imprenta real en post-MVP |
| DT-08 | No hay integración con imprenta digital real | Alto | Cuando se cierre proveedor |

## 3. Finanzas

| ID | Deuda | Impacto | Acción futura |
|---|---|---|---|
| DT-09 | Pago multi-factura se hace con llamadas múltiples, no con `batch_id` | Medio | Refinar en post-MVP |
| DT-10 | Tasa de cambio en pagos usa 550 por defecto en algunos lugares | Medio | Usar tasa BCV del día en post-MVP |
| DT-11 | `AuditCashSessionAction` no valida que el usuario sea supervisora | Medio | Implementar permisos en Fase 7 |
| DT-12 | `PaySettlementAction` paga la `Payable` inmediatamente | Medio | Pago diferido en post-MVP |
| DT-13 | `ReceivableResource` no tiene acción "Cobrar" con pago multi-factura | Medio | Post-MVP |
| DT-14 | CxP no tiene vencimientos ni alertas | Bajo | Post-MVP |
| DT-15 | Compras a crédito sin control de vencimientos | Bajo | Aceptado MVP |

## 4. Inventario

| ID | Deuda | Impacto | Acción futura |
|---|---|---|---|
| DT-16 | Ajuste de inventario con signo manual en Filament | Medio | Refinar en post-MVP |
| DT-17 | Kardex solo muestra movimientos, no saldo acumulado | Medio | Agregar columna de saldo corrido en post-MVP |
| DT-18 | Compras en `draft` no se pueden eliminar desde la UI | Bajo | Post-MVP |

## 5. Reportes y auditoría

| ID | Deuda | Impacto | Acción futura |
|---|---|---|---|
| DT-19 | Particiones de `audit_events` solo cubren 12 meses | Medio | Job programado para crear particiones futuras en Fase 8 |
| DT-20 | `ReportResource` no permite descargar el JSON desde la UI | Medio | Acción "Descargar" en post-MVP |
| DT-21 | `SalesBookService` no exporta a CSV/PDF con formato SENIAT | Medio | Exportación con formato del contador en post-MVP |
| DT-22 | `CashClosingService` requiere sesión `audited` | Bajo | Correcto por diseño |

## 6. UI y experiencia

| ID | Deuda | Impacto | Acción futura |
|---|---|---|---|
| DT-23 | Diseño visual del módulo de facturación es difícil de entender | Medio | Post-MVP (nota del usuario) |
| DT-24 | `SettlementResource` sin gestión visual de `SettlementItem` | Medio | Post-MVP |
| DT-25 | Indicador de tenant en barra superior diferido | Bajo | Post-MVP |
| DT-26 | `RoleAssignmentResource` y `PartyRoleResource` sin filtros avanzados | Bajo | Post-MVP |

## 7. Integraciones futuras

| ID | Deuda | Impacto | Acción futura |
|---|---|---|---|
| DT-27 | Integración con morbilidad (PostgreSQL) | Medio | Post-MVP 2 |
| DT-28 | Integración con flujo de caja (MySQL) | Medio | Post-MVP 2 |
| DT-29 | Clínica remota (VPS/VPN) | Alto | Post-MVP 2 |
| DT-30 | Consolidación de grupo (reportes consolidados) | Medio | Post-MVP 1 |
