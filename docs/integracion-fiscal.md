# Integración Fiscal — NexusMed

## 1. Arquitectura

NexusMed usa el patrón Adapter para la integración con la Imprenta Digital Autorizada:

- **BILLING (motor fiscal)**: genera documentos, calcula impuestos, gestiona estados internos.
- **Puerto de integración**: interfaz estándar (`enviarDocumento`, `consultarEstado`, `reintentarEnvio`, `validarEstructura`).
- **Adaptador (Mock)**: simula el contrato del proveedor. En producción, se reemplaza por el adaptador real.

## 2. Mock fiscal

El Mock simula 5 escenarios:
- `accepted`: documento aceptado, número y control asignados.
- `rejected`: documento rechazado (estructura, RIF, etc.).
- `timeout`: sin respuesta.
- `pending`: validación en curso.
- `slow`: respuesta lenta con latencia configurable.

La configuración está en `config/mock_printer.php`.

## 3. Idempotencia

Cada solicitud al Mock incluye un `idempotency_key`. Si se repite, el Mock devuelve la respuesta previa sin reenviar al proveedor.

## 4. Contingencia

- Documentos en `sent` que superan el umbral (configurable por tenant) pasan a `contingency`.
- El job `ReconcileFiscalDocuments` regulariza documentos en `contingency` si el Mock acepta.
- El job `AlertContingencyDocuments` alerta a Super-admin si un documento lleva 24h en `contingency` (D-89).
- El scheduler ejecuta ambos jobs cada 15 minutos.

## 5. Reporte mensual de números de control

El comando `nexusmed:mock-report {tenant_id} {period}` genera el reporte mensual de números de control (D-106), guardado en `storage/app/reports/mock-report-{tenant_id}-{period}.json`.

## 6. Flujo completo

1. Emisión de factura → `IssueInvoiceAction` → Mock (accepted) → `issued`.
2. Generación de honorarios → `GenerateFeesService` → `Fee`.
3. Creación de CxC → `CreateReceivableService` → `Receivable`.
4. Cobro → `RegisterPaymentAction` → `CashMovement` + `ReceivablePayment`.
5. Liquidación → `SettleFeesAction` → `Settlement` + `SettlementItem`.
6. Pago al profesional → `PaySettlementAction` → factura administrativa + `Payable` + `PayablePayment` + `CashMovement`.
7. Auditoría → `AuditService` → `AuditEvent`.
8. Reportes → `SalesBookService`, `SalesByPeriodService`, `ReceivablesPayablesService`, `CashClosingService`.