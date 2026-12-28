# NexusMed — Sistema Administrativo y de Facturación Electrónica

Sistema administrativo y de facturación electrónica para clínicas privadas en Venezuela, bajo modelo multi-tenant (multiempresa).

## Stack tecnológico

- **Backend:** Laravel 12 + PHP 8.3
- **Panel administrativo:** Filament 4.x
- **Base de datos:** PostgreSQL 18
- **Colas y caché:** Redis 8 (WSL2)
- **Frontend:** Tailwind CSS 4 + Vite
- **Control de versiones:** Git

## Requisitos

- PHP 8.3+
- Composer 2.x
- PostgreSQL 18+
- Redis 8 (vía WSL2)
- Node.js 20 LTS+
- Git

## Instalación

1. Clonar el repositorio:
   ```bash
   git clone https://github.com/tu-usuario/nexusmed.git
   cd nexusmed
   ```

2. Instalar dependencias:
   ```bash
   composer install
   npm install
   ```

3. Configurar `.env`:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. Configurar la base de datos en `.env`:
   ```env
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=nexusmed
   DB_USERNAME=nexusmed_app
   DB_PASSWORD=tu_password
   ```

5. Ejecutar migraciones:
   ```bash
   php artisan migrate
   ```

6. Sembrar datos base:
   ```bash
   php artisan nexusmed:seed-identity
   php artisan nexusmed:seed-parties
   php artisan nexusmed:seed-catalog
   php artisan nexusmed:seed-professionals
   php artisan db:seed --class=NumberingSequenceSeeder
   php artisan db:seed --class=CashRegisterSeeder
   ```

7. Compilar assets:
   ```bash
   npm run dev
   ```

8. Iniciar el servidor:
   ```bash
   php artisan serve
   ```

9. Acceder a `/admin` y crear un usuario Super-admin.

## Módulos del MVP

| Módulo | Descripción |
|---|---|
| IDENTITY & ACCESS | Clínicas, usuarios, roles, permisos, multi-tenant |
| PARTIES | Pacientes, clientes fiscales, aseguradoras, empresas, profesionales, proveedores |
| CATALOG | Servicios, productos, categorías, unidades, reglas de distribución de honorarios |
| BILLING | Facturas, notas de crédito, notas de débito, snapshot fiscal, Mock de imprenta digital |
| PAYROLL | Honorarios generados, liquidaciones, pagos a profesionales, factura administrativa |
| FINANCE | Cobros, caja, cuentas por cobrar, cuentas por pagar, multimoneda, arqueo |
| INVENTORY | Stock, movimientos, compras a proveedores, kardex |
| REPORTING & AUDIT | Auditoría inmutable, libro de ventas, ventas por período, CxC/CxP, cierre de caja |

## Arquitectura

- **8 esquemas PostgreSQL:** `identity`, `parties`, `catalog`, `billing`, `finance`, `payroll`, `inventory`, `reporting`.
- **39 tablas** distribuidas en los 8 esquemas.
- **RLS (Row-Level Security)** activo en todas las tablas de negocio para aislamiento multi-tenant.
- **Patrón Adapter** para la integración con la imprenta digital (Mock en MVP).
- **Colas Redis** para procesos asíncronos (reconciliación, contingencia).
- **Auditoría inmutable** en `reporting.audit_events` (particionada mensualmente).

## Comandos artisan

| Comando | Descripción |
|---|---|
| `nexusmed:seed-identity` | Siembra permisos, roles y asignaciones |
| `nexusmed:seed-parties` | Siembra especialidades médicas |
| `nexusmed:seed-catalog` | Siembra catálogo base para un tenant |
| `nexusmed:seed-professionals` | Siembra profesionales de ejemplo |
| `nexusmed:mock-report` | Genera reporte mensual de números de control |
| `nexusmed:sales-book` | Genera Libro de Ventas |
| `nexusmed:report` | Genera reportes esenciales |
| `nexusmed:fiscal-jobs` | Ejecuta jobs de reconciliación y contingencia |

## Documentación adicional

- `docs/integracion-fiscal.md` — Integración con el Mock fiscal.
- `docs/flujo-completo.md` — Flujo completo de emisión, cobro, honorarios y reportes.
- `docs/adr/` — Decisiones arquitectónicas (ADRs).

## Licencia

Propietario — NexusMed.
