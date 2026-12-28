# Resumen Consolidado del MVP — NexusMed

## 1. Sprints completados

| Sprint | Bounded Context | Estado |
|---|---|---|
| 1 | IDENTITY & ACCESS | ✅ Cerrado |
| 2 | PARTIES | ✅ Cerrado |
| 3 | CATALOG | ✅ Cerrado |
| 4 | BILLING | ✅ Cerrado |
| 5 | PAYROLL | ✅ Cerrado |
| 6 | FINANCE | ✅ Cerrado |
| 7 | INVENTORY | ✅ Cerrado |
| 8 | REPORTING & AUDIT | ✅ Cerrado |
| 9 | Integración Mock fiscal | ✅ Cerrado |
| 10 | Pruebas de aislamiento y cierre | ✅ Cerrado |

## 2. Métricas del MVP

| Métrica | Valor |
|---|---|
| Bounded contexts | 8 |
| Esquemas PostgreSQL | 8 |
| Tablas | 39 |
| Modelos Eloquent | 39 |
| Recursos Filament | 17 |
| Actions | 15+ |
| Servicios | 10+ |
| Jobs | 2 |
| Comandos artisan | 8+ |
| Decisiones arquitectónicas (D-XX) | 204 |
| Riesgos identificados (R-XX) | 185 |
| Reglas de negocio (RN-XX) | 36 |
| Deudas técnicas (DT-XX) | 30 |

## 3. Módulos del MVP

| Módulo | Funcionalidades principales |
|---|---|
| IDENTITY & ACCESS | Clínicas, usuarios, roles, permisos, asignaciones, multi-tenant con RLS |
| PARTIES | Pacientes, clientes fiscales, aseguradoras, empresas, profesionales, proveedores, especialidades |
| CATALOG | Servicios, productos, categorías, unidades, precios USD, clasificación fiscal, reglas de distribución |
| BILLING | Facturas, NC, ND, snapshot fiscal, numeración, Mock fiscal, contingencias, reconciliación |
| PAYROLL | Honorarios, liquidaciones, pagos, factura administrativa al médico |
| FINANCE | Cobros, caja, CxC, CxP, multimoneda, arqueo, cierre de caja |
| INVENTORY | Stock, movimientos, compras, kardex, alertas de stock mínimo |
| REPORTING & AUDIT | Auditoría inmutable, libro de ventas, ventas por período, CxC/CxP, cierre de caja |

## 4. Cumplimiento fiscal

| Aspecto | Implementación |
|---|---|
| Servicios médico-asistenciales | Exentos de IVA (Ley de IVA Art. 19 numeral 5) |
| Factura administrativa por honorarios | Gravada con IVA 16% (D-98) |
| Arrendamiento de consultorios | Gravado con IVA 16% (D-94) |
| Gastos administrativos | Gravados con IVA 16% (D-95) |
| IGTF | 3% sobre pagos en divisas (en FINANCE) |
| Snapshot fiscal | Incluye tasa de cambio y montos en USD y VES (D-24) |
| Numeración fiscal | Asignada por el Mock (simula imprenta digital) |
| Contingencia | Alerta a 24h, regularización con PDF (D-89) |
| Reporte mensual de números de control | Generado por `nexusmed:mock-report` (D-106) |

## 5. Seguridad

| Aspecto | Implementación |
|---|---|
| Aislamiento multi-tenant | RLS + `TenantScope` + middleware |
| Autenticación | Filament + `Identity\User` con `password_hash` |
| Roles y permisos | RBAC dinámico con roles globales y asignación por tenant |
| CSRF | Activo en formularios de Filament |
| Validación de entradas | Reglas de Filament + validación en Actions |
| SQL Injection | Eloquent + consultas preparadas |
| Auditoría | Eventos inmutables en `reporting.audit_events` |
| Contraseñas | Bcrypt (hash) |
| Credenciales | `.env` en `.gitignore` |

## 6. Stack tecnológico

| Componente | Versión |
|---|---|
| PHP | 8.3.37 |
| Laravel | 12.77.0 |
| Filament | 4.x |
| PostgreSQL | 18.7 |
| Redis | 8.0.5 (WSL2) |
| Node.js | 26.14.0 LTS |
| Composer | 2.11.3 |
| Git | 2.56.1 |

## 7. Próximos pasos (post-MVP)

1. **Fase 7 — Pruebas y aseguramiento de calidad:** pruebas unitarias, integración, aislamiento, concurrencia, fiscales, seguridad.
2. **Fase 8 — Despliegue y puesta en producción:** infraestructura, configuración del servidor, SSL, backups, monitoreo.
3. **Post-MVP 1:** consolidación de grupo, CRUD de permisos desde UI, anticipos de honorarios, vencimientos de CxP, reportes avanzados.
4. **Post-MVP 2:** integración con morbilidad, flujo de caja, guías de despacho, clínica remota (VPS/VPN).
5. **Integración con imprenta digital real:** cuando se cierre el proveedor.