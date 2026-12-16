<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Escenario por defecto
    |--------------------------------------------------------------------------
    | Valores: accepted, rejected, timeout, pending, slow
    */
    'default_scenario' => env('MOCK_PRINTER_SCENARIO', 'accepted'),

    /*
    |--------------------------------------------------------------------------
    | Código de error si el escenario es rejected
    |--------------------------------------------------------------------------
    */
    'rejection_code' => env('MOCK_PRINTER_REJECTION_CODE', 'ERR_STRUCTURE_INVALID'),

    /*
    |--------------------------------------------------------------------------
    | Latencia simulada (milisegundos)
    |--------------------------------------------------------------------------
    */
    'latency_ms' => env('MOCK_PRINTER_LATENCY_MS', 0),

    /*
    |--------------------------------------------------------------------------
    | Escenarios por documento (sobrescribe el default)
    |--------------------------------------------------------------------------
    | Ejemplo: ['uuid-documento-1' => 'rejected', 'uuid-documento-2' => 'timeout']
    */
    'scenario_by_document' => [],

    /*
    |--------------------------------------------------------------------------
    | Rango de numeración por defecto
    |--------------------------------------------------------------------------
    */
    'numbering_range' => [
        'series' => 'A',
        'start' => 1,
        'end' => 999999,
    ],
];