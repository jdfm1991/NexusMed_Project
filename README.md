Tienes toda la razón en los dos puntos. El `README.md` actual menciona la configuración de la base de datos, pero **no detalla la creación del rol `nexusmed_app` con sus permisos granulares**, ni la **configuración de zona horaria**, ni un **seeder de administrador inicial** que sea seguro para producción.

Vamos a resolverlo con dos entregables: un **seeder de Super-admin seguro** (que no hardcodea credenciales) y un **`README.md` actualizado** con la guía de despliegue completa.

---

## 1. Seeder de usuario administrador inicial (seguro para producción)

El problema de un seeder con credenciales hardcodeadas es que **si el repositorio es público o el código se filtra, las credenciales quedan expuestas** . La práctica recomendada es usar un **comando artisan** que cree el usuario **solo si no existe**, y que genere una contraseña aleatoria o la pida interactivamente .

### Paso 1: Crear el comando `nexusmed:create-admin`

```powershell
php artisan make:command CreateAdminCommand
```

Edita `app/Console/Commands/CreateAdminCommand.php`:

```php
<?php

namespace App\Console\Commands;

use App\Models\Identity\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateAdminCommand extends Command
{
    protected $signature = 'nexusmed:create-admin 
                            {--email= : Email del administrador}
                            {--name= : Nombre del administrador}
                            {--password= : Contraseña (si no se pasa, se genera una aleatoria)}';

    protected $description = 'Crea el usuario Super-admin inicial si no existe ninguno';

    public function handle(): int
    {
        // Verificar si ya existe un Super-admin
        $existingAdmin = User::where('is_super_admin', true)->first();

        if ($existingAdmin) {
            $this->info("Ya existe un Super-admin: {$existingAdmin->email}");
            return self::SUCCESS;
        }

        $email = $this->option('email') ?? $this->ask('Email del administrador');
        $name = $this->option('name') ?? $this->ask('Nombre del administrador');
        $password = $this->option('password') ?? Str::password(16);

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('El email no es válido.');
            return self::FAILURE;
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password_hash' => Hash::make($password),
            'is_active' => true,
            'is_super_admin' => true,
        ]);

        $this->info('Super-admin creado correctamente.');
        $this->line("Email: {$email}");
        $this->line("Contraseña: {$password}");
        $this->warn('Guarda esta contraseña en un lugar seguro. No se volverá a mostrar.');

        return self::SUCCESS;
    }
}
```

> **Nota:** el comando **solo crea el usuario si no existe ningún Super-admin**. Si ya existe, no hace nada. Esto evita duplicados y es seguro para ejecutar en producción . La contraseña se genera aleatoriamente si no se pasa `--password`, y se muestra **una sola vez**.

### Paso 2: Uso en el despliegue

```powershell
php artisan nexusmed:create-admin --email=admin@tudominio.com --name="Administrador"
```

O interactivamente:

```powershell
php artisan nexusmed:create-admin
```

---

## 2. `README.md` actualizado con guía de despliegue completa

Reemplaza el contenido de `README.md` con este documento actualizado. He añadido las secciones que faltaban: **creación de BD y usuario en PostgreSQL con permisos granulares**, **zona horaria**, **seeder de admin**, y **notas de despliegue en Windows Server**.

```markdown
# NexusMed — Sistema Administrativo y de Facturación Electrónica

Sistema administrativo y de facturación electrónica para clínicas privadas en Venezuela, bajo modelo multi-tenant (multiempresa).

## Stack tecnológico

- **Backend:** Laravel 12 + PHP 8.3
- **Panel administrativo:** Filament 4.x
- **Base de datos:** PostgreSQL 18
- **Colas y caché:** Redis 8 (WSL2 en desarrollo, Memurai/MSOpenTech en Windows Server)
- **Frontend:** Tailwind CSS 4 + Vite
- **Control de versiones:** Git

## Requisitos

- PHP 8.3+
- Composer 2.x
- PostgreSQL 18+
- Redis 8
- Node.js 20 LTS+
- Git

## Instalación (desarrollo)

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

4. Configurar la base de datos en `.env` (ver sección **Configuración de PostgreSQL** más abajo).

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

7. Crear el Super-admin inicial:
   ```bash
   php artisan nexusmed:create-admin --email=admin@tudominio.com --name="Administrador"
   ```

8. Compilar assets:
   ```bash
   npm run dev
   ```

9. Iniciar el servidor:
   ```bash
   php artisan serve
   ```

10. Acceder a `/admin` con las credenciales del Super-admin.

---

## Configuración de PostgreSQL (producción y desarrollo)

### 1. Crear el rol de la aplicación

Conéctate a PostgreSQL como superusuario (`postgres`) y crea el rol `nexusmed_app` **sin privilegios de superusuario**:

```sql
CREATE ROLE nexusmed_app WITH LOGIN PASSWORD 'tu_password_segura';
```

> **Importante:** `nexusmed_app` **no debe ser superusuario ni tener `BYPASSRLS`**. Si lo es, RLS (Row-Level Security) no se aplicará y el aislamiento multi-tenant fallará .

### 2. Crear la base de datos

```sql
CREATE DATABASE nexusmed OWNER nexusmed_app;
```

### 3. Otorgar permisos sobre el esquema `public`

```sql
\c nexusmed

GRANT ALL PRIVILEGES ON SCHEMA public TO nexusmed_app;
GRANT ALL PRIVILEGES ON ALL TABLES IN SCHEMA public TO nexusmed_app;
GRANT ALL PRIVILEGES ON ALL SEQUENCES IN SCHEMA public TO nexusmed_app;
```

> **Nota:** en PostgreSQL, otorgar permisos sobre una tabla **no otorga automáticamente permisos sobre las secuencias** asociadas (como `jobs_id_seq`) . Por eso se incluye `ALL SEQUENCES`.

### 4. Permisos sobre los esquemas de la aplicación

NexusMed usa 9 esquemas personalizados. Después de ejecutar las migraciones (que crean los esquemas y las tablas), otorga permisos a `nexusmed_app`:

```sql
-- Permisos de uso y creación sobre los esquemas
GRANT ALL PRIVILEGES ON SCHEMA identity TO nexusmed_app;
GRANT ALL PRIVILEGES ON SCHEMA parties TO nexusmed_app;
GRANT ALL PRIVILEGES ON SCHEMA catalog TO nexusmed_app;
GRANT ALL PRIVILEGES ON SCHEMA billing TO nexusmed_app;
GRANT ALL PRIVILEGES ON SCHEMA finance TO nexusmed_app;
GRANT ALL PRIVILEGES ON SCHEMA payroll TO nexusmed_app;
GRANT ALL PRIVILEGES ON SCHEMA inventory TO nexusmed_app;
GRANT ALL PRIVILEGES ON SCHEMA reporting TO nexusmed_app;
GRANT ALL PRIVILEGES ON SCHEMA clinical TO nexusmed_app;

-- Permisos sobre todas las tablas de cada esquema
GRANT ALL PRIVILEGES ON ALL TABLES IN SCHEMA identity TO nexusmed_app;
GRANT ALL PRIVILEGES ON ALL TABLES IN SCHEMA parties TO nexusmed_app;
GRANT ALL PRIVILEGES ON ALL TABLES IN SCHEMA catalog TO nexusmed_app;
GRANT ALL PRIVILEGES ON ALL TABLES IN SCHEMA billing TO nexusmed_app;
GRANT ALL PRIVILEGES ON ALL TABLES IN SCHEMA finance TO nexusmed_app;
GRANT ALL PRIVILEGES ON ALL TABLES IN SCHEMA payroll TO nexusmed_app;
GRANT ALL PRIVILEGES ON ALL TABLES IN SCHEMA inventory TO nexusmed_app;
GRANT ALL PRIVILEGES ON ALL TABLES IN SCHEMA reporting TO nexusmed_app;
GRANT ALL PRIVILEGES ON ALL TABLES IN SCHEMA clinical TO nexusmed_app;

-- Permisos sobre todas las secuencias de cada esquema
GRANT ALL PRIVILEGES ON ALL SEQUENCES IN SCHEMA identity TO nexusmed_app;
GRANT ALL PRIVILEGES ON ALL SEQUENCES IN SCHEMA parties TO nexusmed_app;
GRANT ALL PRIVILEGES ON ALL SEQUENCES IN SCHEMA catalog TO nexusmed_app;
GRANT ALL PRIVILEGES ON ALL SEQUENCES IN SCHEMA billing TO nexusmed_app;
GRANT ALL PRIVILEGES ON ALL SEQUENCES IN SCHEMA finance TO nexusmed_app;
GRANT ALL PRIVILEGES ON ALL SEQUENCES IN SCHEMA payroll TO nexusmed_app;
GRANT ALL PRIVILEGES ON ALL SEQUENCES IN SCHEMA inventory TO nexusmed_app;
GRANT ALL PRIVILEGES ON ALL SEQUENCES IN SCHEMA reporting TO nexusmed_app;
GRANT ALL PRIVILEGES ON ALL SEQUENCES IN SCHEMA clinical TO nexusmed_app;
```

> **Nota:** si las migraciones se ejecutan como `postgres` (superusuario), las tablas son propiedad de `postgres`. Para que `nexusmed_app` pueda hacer `DROP TABLE` (necesario para `RefreshDatabase` en tests y para futuras migraciones), cambia el dueño de las tablas:
> ```sql
> DO $$
> DECLARE r RECORD;
> BEGIN
>   FOR r IN (SELECT schemaname, tablename FROM pg_tables WHERE schemaname IN ('public','identity','parties','catalog','billing','finance','payroll','inventory','reporting','clinical')) LOOP
>     EXECUTE format('ALTER TABLE %I.%I OWNER TO nexusmed_app', r.schemaname, r.tablename);
>   END LOOP;
> END $$;
> ```

### 5. Configuración de zona horaria

Venezuela usa `America/Caracas` (UTC-4). Configura **tanto PostgreSQL como Laravel** para evitar desfases de 4 horas en los timestamps .

**En PostgreSQL** (como superusuario, conectado a `nexusmed`):

```sql
ALTER DATABASE nexusmed SET timezone TO 'America/Caracas';
```

**En Laravel** (`.env`):

```env
APP_TIMEZONE=America/Caracas
```

**Verificar:**

```sql
SHOW timezone;  -- Debe mostrar 'America/Caracas'
```

```php
php artisan tinker
>>> config('app.timezone')  // 'America/Caracas'
>>> now()->timezone          // 'America/Caracas'
```

### 6. Configuración de RLS (Row-Level Security)

Las migraciones de NexusMed crean las políticas RLS (`tenant_isolation`) automáticamente. Sin embargo, **en desarrollo se desactivaron temporalmente** para facilitar el CRUD. Para reactivarlas en producción:

```sql
-- Reactivar RLS en todas las tablas de negocio
ALTER TABLE identity.role_assignments ENABLE ROW LEVEL SECURITY;
ALTER TABLE parties.party_roles ENABLE ROW LEVEL SECURITY;
ALTER TABLE parties.professional_specialties ENABLE ROW LEVEL SECURITY;
ALTER TABLE catalog.categories ENABLE ROW LEVEL SECURITY;
ALTER TABLE catalog.units ENABLE ROW LEVEL SECURITY;
ALTER TABLE catalog.services ENABLE ROW LEVEL SECURITY;
ALTER TABLE catalog.products ENABLE ROW LEVEL SECURITY;
ALTER TABLE catalog.distribution_rules ENABLE ROW LEVEL SECURITY;
ALTER TABLE billing.documents ENABLE ROW LEVEL SECURITY;
ALTER TABLE billing.document_lines ENABLE ROW LEVEL SECURITY;
ALTER TABLE billing.fiscal_snapshots ENABLE ROW LEVEL SECURITY;
ALTER TABLE billing.print_responses ENABLE ROW LEVEL SECURITY;
ALTER TABLE billing.numbering_sequences ENABLE ROW LEVEL SECURITY;
ALTER TABLE finance.cash_registers ENABLE ROW LEVEL SECURITY;
ALTER TABLE finance.cash_sessions ENABLE ROW LEVEL SECURITY;
ALTER TABLE finance.cash_movements ENABLE ROW LEVEL SECURITY;
ALTER TABLE finance.cash_audits ENABLE ROW LEVEL SECURITY;
ALTER TABLE finance.receivables ENABLE ROW LEVEL SECURITY;
ALTER TABLE finance.receivable_payments ENABLE ROW LEVEL SECURITY;
ALTER TABLE finance.payables ENABLE ROW LEVEL SECURITY;
ALTER TABLE finance.payable_payments ENABLE ROW LEVEL SECURITY;
ALTER TABLE payroll.fees ENABLE ROW LEVEL SECURITY;
ALTER TABLE payroll.settlements ENABLE ROW LEVEL SECURITY;
ALTER TABLE payroll.settlement_items ENABLE ROW LEVEL SECURITY;
ALTER TABLE inventory.stock_items ENABLE ROW LEVEL SECURITY;
ALTER TABLE inventory.stock_movements ENABLE ROW LEVEL SECURITY;
ALTER TABLE inventory.purchases ENABLE ROW LEVEL SECURITY;
ALTER TABLE inventory.purchase_items ENABLE ROW LEVEL SECURITY;
ALTER TABLE clinical.admissions ENABLE ROW LEVEL SECURITY;
ALTER TABLE clinical.admission_charges ENABLE ROW LEVEL SECURITY;
ALTER TABLE clinical.admission_diagnoses ENABLE ROW LEVEL SECURITY;
ALTER TABLE reporting.audit_events ENABLE ROW LEVEL SECURITY;
ALTER TABLE reporting.report_executions ENABLE ROW LEVEL SECURITY;
```

> **Nota:** `catalog.currency_rates` y `catalog.cie10_chapters` son **globales** (sin `tenant_id`), por lo que **no llevan RLS**. Su política es `USING (true)` para todos los roles.

---

## Despliegue en Windows Server (IIS)

### 1. Configuración de IIS

- **Application Pool:** sin managed code, identidad `IIS AppPool\nexusmed`.
- **Physical path:** `C:\inetpub\nexusmed\public`.
- **Handler Mapping:** `*.php` → `FastCgiModule` → `C:\PHP\php-cgi.exe`.
- **URL Rewrite:** instalar el módulo y copiar `web.config` a `public/`.

### 2. Permisos de carpetas

El App Pool necesita permisos `Modify` sobre:

```
C:\inetpub\nexusmed\storage
C:\inetpub\nexusmed\bootstrap\cache
```

### 3. Comandos de despliegue

```powershell
cd C:\inetpub\nexusmed

composer install --no-dev --optimize-autoloader
php artisan key:generate
php artisan config:cache
php artisan migrate --force
php artisan storage:link
php artisan optimize

# Sembrar datos base (solo primera vez)
php artisan nexusmed:seed-identity
php artisan nexusmed:seed-parties
php artisan nexusmed:seed-catalog
php artisan nexusmed:seed-professionals
php artisan db:seed --class=NumberingSequenceSeeder
php artisan db:seed --class=CashRegisterSeeder

# Crear Super-admin inicial
php artisan nexusmed:create-admin --email=admin@tudominio.com --name="Administrador"
```

### 4. Queue Worker (NSSM)

```powershell
nssm install NexusMedQueue "C:\PHP\php.exe" "artisan queue:work redis --sleep=3 --tries=3 --timeout=60"
nssm set NexusMedQueue AppDirectory "C:\inetpub\nexusmed"
nssm set NexusMedQueue Start SERVICE_AUTO_START
nssm start NexusMedQueue
```

### 5. Scheduler (Task Scheduler)

- **Programa:** `C:\PHP\php.exe`
- **Argumentos:** `artisan schedule:run`
- **Inicio:** `C:\inetpub\nexusmed`
- **Trigger:** cada 1 minuto, indefinidamente.

---

## Módulos del MVP

| Módulo | Descripción |
|---|---|
| IDENTITY & ACCESS | Clínicas, usuarios, roles, permisos, multi-tenant |
| PARTIES | Pacientes, clientes fiscales, aseguradoras, empresas, profesionales, proveedores |
| CATALOG | Servicios, productos, categorías, unidades, reglas de distribución de honorarios, tasas de cambio, capítulos CIE-10 |
| BILLING | Facturas, notas de crédito, notas de débito, snapshot fiscal, Mock de imprenta digital |
| PAYROLL | Honorarios generados, liquidaciones, pagos a profesionales, factura administrativa |
| FINANCE | Cobros, caja, cuentas por cobrar, cuentas por pagar, multimoneda, arqueo |
| INVENTORY | Stock, movimientos, compras a proveedores, kardex |
| CLINICAL | Ingresos (ambulatorio/hospitalización/emergencia), cargos, diagnósticos CIE-10 |
| REPORTING & AUDIT | Auditoría inmutable, libro de ventas, ventas por período, CxC/CxP, cierre de caja, morbilidad |

## Arquitectura

- **9 esquemas PostgreSQL:** `identity`, `parties`, `catalog`, `billing`, `finance`, `payroll`, `inventory`, `reporting`, `clinical`.
- **RLS (Row-Level Security)** activo en todas las tablas de negocio con `tenant_id`.
- **Patrón Adapter** para la integración con la imprenta digital (Mock en MVP).
- **Colas Redis** para procesos asíncronos (reconciliación, contingencia, sincronización BCV).
- **Auditoría inmutable** en `reporting.audit_events` (particionada mensualmente).

## Comandos artisan

| Comando | Descripción |
|---|---|
| `nexusmed:seed-identity` | Siembra permisos, roles y asignaciones |
| `nexusmed:seed-parties` | Siembra especialidades médicas |
| `nexusmed:seed-catalog` | Siembra catálogo base para un tenant |
| `nexusmed:seed-professionals` | Siembra profesionales de ejemplo |
| `nexusmed:create-admin` | Crea el Super-admin inicial (solo si no existe) |
| `nexusmed:mock-report` | Genera reporte mensual de números de control |
| `nexusmed:sales-book` | Genera Libro de Ventas |
| `nexusmed:report` | Genera reportes esenciales |
| `nexusmed:morbidity-report` | Genera reporte de morbilidad |
| `nexusmed:fiscal-jobs` | Ejecuta jobs de reconciliación y contingencia |
| `nexusmed:sync-bcv` | Sincroniza la tasa del BCV |

## Documentación adicional

- `docs/integracion-fiscal.md` — Integración con el Mock fiscal.
- `docs/flujo-completo.md` — Flujo completo de emisión, cobro, honorarios y reportes.
- `docs/guia-de-uso.md` — Guía de uso para usuarios finales.
- `docs/deuda-tecnica.md` — Registro de deuda técnica.
- `docs/resumen-mvp.md` — Resumen consolidado del MVP.

## Licencia

Propietario — NexusMed.
```
