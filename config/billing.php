<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Umbral para pasar de 'sent' a 'contingency' (minutos)
    |--------------------------------------------------------------------------
    | Configurable por tenant (D-114). Por defecto 60 minutos.
    */
    'sent_to_contingency_minutes' => env('BILLING_SENT_TO_CONTINGENCY_MINUTES', 60),

    /*
    |--------------------------------------------------------------------------
    | Plazo máximo en contingencia antes de alertar (horas)
    |--------------------------------------------------------------------------
    | D-89: 24 horas.
    */
    'contingency_alert_hours' => env('BILLING_CONTINGENCY_ALERT_HOURS', 24),
];