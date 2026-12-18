<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Crear la tabla padre particionada por rango de fecha (mensual)
        DB::statement("
            CREATE TABLE reporting.audit_events (
                id uuid NOT NULL,
                tenant_id uuid,
                actor_user_id uuid,
                action varchar(100) NOT NULL,
                entity_type varchar(100) NOT NULL,
                entity_id uuid,
                payload jsonb DEFAULT '{}',
                created_at timestamptz NOT NULL DEFAULT now(),
                PRIMARY KEY (id, created_at)
            ) PARTITION BY RANGE (created_at)
        ");

        // Crear particiones para los próximos 12 meses
        $start = now()->startOfMonth();
        for ($i = 0; $i < 12; $i++) {
            $from = $start->copy()->addMonths($i)->format('Y-m-d');
            $to = $start->copy()->addMonths($i + 1)->format('Y-m-d');
            $partitionName = 'audit_events_' . $start->copy()->addMonths($i)->format('Y_m');

            DB::statement("
                CREATE TABLE reporting.{$partitionName}
                PARTITION OF reporting.audit_events
                FOR VALUES FROM ('{$from}') TO ('{$to}')
            ");
        }

        // Índices en la tabla padre (se propagan a las particiones)
        DB::statement('CREATE INDEX audit_events_tenant_created_idx ON reporting.audit_events (tenant_id, created_at)');
        DB::statement('CREATE INDEX audit_events_entity_idx ON reporting.audit_events (entity_type, entity_id)');
        DB::statement('CREATE INDEX audit_events_actor_idx ON reporting.audit_events (actor_user_id, created_at)');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS reporting.audit_events CASCADE');
    }
};