<?php

namespace App\Jobs;

use App\Models\Billing\Document;
use App\Models\Identity\User;
use Filament\Notifications\Notification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class AlertContingencyDocuments implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        $alertHours = config('billing.contingency_alert_hours', 24);

        $docs = Document::withoutGlobalScopes()
            ->where('status', 'contingency')
            ->where('updated_at', '<', now()->subHours($alertHours))
            ->get();

        if ($docs->isEmpty()) {
            return;
        }

        // Notificar a Gerente Corporativo y Super-admin
        $recipients = User::where('is_super_admin', true)->get();

        foreach ($recipients as $user) {
            Notification::make()
                ->title("Documentos en contingencia por más de {$alertHours} horas")
                ->body("Hay {$docs->count()} documento(s) en contingencia que requieren regularización.")
                ->danger()
                ->sendToDatabase($user);
        }

        Log::warning("Alerta de contingencia: {$docs->count()} documentos llevan más de {$alertHours} horas en contingencia.");
    }
}