# Flujo Completo — NexusMed

## 1. Emisión de factura

1. Crear borrador de factura con líneas `clinic_income` y `professional_fee`.
2. Ejecutar `IssueInvoiceAction`:
   - Validación de estado, líneas, cliente y tasa.
   - Bloqueo pesimista sobre `numbering_sequences`.
   - Envío al Mock (escenario configurado).
   - Snapshot fiscal.
   - Generación de honorarios (`GenerateFeesService`).
   - Creación de CxC (`CreateReceivableService`).
   - Auditoría (`AuditService::logInvoiceIssued`).
   - Cambio de estado a `issued`.

## 2. Cobro

1. Ejecutar `RegisterPaymentAction`:
   - Validación de monto y sesión de caja abierta.
   - Creación de `CashMovement` (in).
   - Creación de `ReceivablePayment`.
   - Actualización de CxC (`paid_amount`, `balance`, `status`).
   - Auditoría (`AuditService::logPaymentRegistered`).

## 3. Liquidación

1. Ejecutar `SettleFeesAction`:
   - Validación de liquidación previa.
   - Búsqueda de `Fee` pendientes del profesional en el período.
   - Creación de `Settlement` en `draft`.
   - Creación de `SettlementItem`.
   - Cambio de `Fee` a `settled`.

## 4. Pago al profesional

1. Confirmar liquidación (`status = 'confirmed'`).
2. Ejecutar `PaySettlementAction`:
   - Validación de estado `confirmed`.
   - Cálculo de retención administrativa (porcentaje del tenant).
   - Emisión de factura administrativa al médico (IVA 16%).
   - Creación de `Payable` al profesional.
   - Registro de `PayablePayment` + `CashMovement` (out).
   - Cambio de `Settlement` a `paid`.
   - Cambio de `Fee` a `paid`.
   - Auditoría (`AuditService::logSettlementPaid`).

## 5. Auditoría

Cada operación crítica genera un `AuditEvent` en `reporting.audit_events`:
- `invoice.issued`
- `invoice.voided`
- `payment.registered`
- `payable_payment.registered`
- `stock.movement`
- `fee.generated`
- `settlement.paid`

## 6. Reportes

- `SalesBookService`: Libro de Ventas.
- `SalesByPeriodService`: Ventas por período.
- `ReceivablesPayablesService`: CxC / CxP.
- `CashClosingService`: Cierre de caja.