<?php

declare(strict_types=1);

/*
 * Ecosistema Zona Oriente (portal, Dashboard, Tickets y Oficios). Este sistema por ahora solo recibe llamadas
 * firmadas del portal (alta de cuentas y catalogo); el inicio unico y los avisos a Tickets llegan despues.
 */
return [
    'sistema' => 'oficios',

    'puente' => [
        // MISMO valor que PORTAL_PUENTE_SECRETO_OFICIOS en el .env del portal (32+ caracteres aleatorios).
        // Sin el, las rutas /interno/portal no existen (404).
        'secreto_portal' => env('ECOSISTEMA_PUENTE_SECRETO_PORTAL'),
        // Si se define (lista separada por comas), solo esas IP pueden llamar al puente.
        'ips' => array_values(array_filter(array_map('trim', explode(',', (string) env('ECOSISTEMA_PUENTE_IPS', ''))))),
        'ventana_segundos' => 300,
    ],
];
