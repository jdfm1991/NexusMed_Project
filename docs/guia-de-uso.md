# Guía de Uso — NexusMed

## 1. Acceso al sistema

1. Abre `http://tu-dominio/admin` en el navegador.
2. Inicia sesión con tu email y contraseña.
3. Si eres Super-admin, selecciona una clínica en "Seleccionar Clínica".
4. Si eres usuario de una clínica, el sistema selecciona automáticamente tu clínica.

## 2. Configuración inicial

### 2.1 Crear una clínica

1. Ve a **Configuración y Seguridad → Clínicas → Crear**.
2. Ingresa nombre, RIF, dirección, teléfono y email.
3. Marca "Activa" y guarda.

### 2.2 Crear un usuario

1. Ve a **Configuración y Seguridad → Usuarios → Crear**.
2. Ingresa nombre, email y contraseña.
3. Marca "Activo" y guarda.

### 2.3 Asignar un rol

1. Ve a **Configuración y Seguridad → Asignación de Roles → Crear**.
2. Selecciona el usuario, el rol y la clínica.
3. Selecciona el ámbito ("Clínica") y guarda.

### 2.4 Crear una caja registradora

1. Ve a **Finanzas → Sesiones de Caja → Abrir Caja**.
2. Selecciona la caja y confirma.

## 3. Operación diaria

### 3.1 Registrar un paciente

1. Ve a **Terceros → Personas y Organizaciones → Crear**.
2. Ingresa nombre, tipo de identificación, número y datos de contacto.
3. Guarda.
4. Ve a **Terceros → Roles de Terceros → Crear**.
5. Selecciona el paciente, el rol "Paciente" y la clínica.
6. Guarda.

### 3.2 Emitir una factura

1. Ve a **Facturación → Documentos Fiscales → Crear**.
2. Selecciona el tipo de documento ("Factura"), el cliente fiscal y la tasa de cambio.
3. Agrega las líneas:
   - Línea de ingreso de la clínica (`clinic_income`).
   - Línea de honorario profesional (`professional_fee`) con la regla de distribución y el profesional.
4. Guarda el borrador.
5. En la tabla, haz clic en **Emitir**.
6. El documento pasa a "Emitido" con número y número de control.

### 3.3 Cobrar una factura

1. Ve a **Finanzas → Cuentas por Cobrar**.
2. Busca la CxC de la factura emitida.
3. Haz clic en **Cobrar**.
4. Ingresa el monto, la forma de pago, la moneda y la tasa.
5. Confirma. La CxC se actualiza y se crea el movimiento de caja.

### 3.4 Liquidar y pagar honorarios

1. Ve a **Honorarios → Liquidaciones**.
2. Haz clic en **Liquidar Honorarios**.
3. Selecciona el profesional y el período (inicio y fin).
4. Confirma. Se crea una liquidación en "Borrador".
5. Haz clic en **Confirmar** para cambiar a "Confirmada".
6. Haz clic en **Pagar** para pagar la liquidación. Se emite la factura administrativa al médico y se registra el pago.

### 3.5 Registrar una compra a proveedor

1. Ve a **Inventario → Compras → Crear**.
2. Selecciona el proveedor, la fecha y la moneda.
3. Agrega los ítems (producto, cantidad, costo unitario).
4. Guarda el borrador.
5. En la tabla, haz clic en **Confirmar Compra**. Se generan los movimientos de stock y la CxP.

### 3.6 Registrar un movimiento de stock

1. Ve a **Inventario → Stock**.
2. Busca el producto.
3. Haz clic en **Registrar Movimiento**.
4. Selecciona el tipo (compra, venta, ajuste, devolución), la cantidad y la referencia.
5. Confirma.

## 4. Reportes

### 4.1 Libro de Ventas

1. Ve a **Reportes y Auditoría → Reportes**.
2. Haz clic en **Libro de Ventas**.
3. Ingresa el período (YYYY-MM) y confirma.
4. El reporte se guarda en `storage/app/reports/` y se crea un `ReportExecution`.

### 4.2 Ventas por Período

1. Haz clic en **Ventas por Período**.
2. Ingresa el rango de fechas y agrupa por día, semana o mes.
3. Confirma.

### 4.3 CxC / CxP

1. Haz clic en **CxC / CxP**.
2. El reporte se genera automáticamente con los saldos pendientes.

### 4.4 Cierre de Caja

1. Haz clic en **Cierre de Caja**.
2. Selecciona una sesión de caja auditada.
3. Confirma. El reporte muestra los movimientos por forma de pago y el neto.

## 5. Auditoría

1. Ve a **Reportes y Auditoría → Auditoría**.
2. Filtra por acción, entidad o fecha.
3. Los eventos son inmutables y muestran el actor, la entidad afectada y el payload.

## 6. Cierre de caja

1. Ve a **Finanzas → Sesiones de Caja**.
2. Busca la sesión abierta.
3. Haz clic en **Cerrar Caja**.
4. La supervisora de caja hace clic en **Arqueo**.
5. Ingresa los montos reales por forma de pago.
6. Confirma. El arqueo se registra y la sesión pasa a "Auditada".
