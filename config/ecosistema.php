<?php

declare(strict_types=1);

/*
 * Ecosistema Zona Oriente (portal, Dashboard, Tickets y Oficios). Este sistema por ahora solo recibe llamadas
 * firmadas del portal (alta de cuentas y catalogo); el inicio unico y los avisos a Tickets llegan despues.
 */
return [
    'sistema' => 'oficios',

    // Destino del logo y de «Mis sistemas»; el portal es la puerta de entrada del ecosistema.
    'portal_panel' => env('ECOSISTEMA_PORTAL_PANEL', 'https://zonaorientetm.tech/inicio'),

    // Enlace propio de Oficios para el selector (mismo nombre de clave que en Dashboard y Tickets).
    'oficios_enlace' => rtrim((string) env('ECOSISTEMA_URL_OFICIOS', 'https://oficios.zonaorientetm.tech'), '/'),

    // Direcciones de cada sistema (selector de sistemas y pie).
    'urls' => [
        'dashboard' => rtrim((string) env('ECOSISTEMA_URL_DASHBOARD', 'https://dashboard.zonaorientetm.tech'), '/'),
        'tickets' => rtrim((string) env('ECOSISTEMA_URL_TICKETS', 'https://tickets.zonaorientetm.tech'), '/'),
        'oficios' => rtrim((string) env('ECOSISTEMA_URL_OFICIOS', 'https://oficios.zonaorientetm.tech'), '/'),
    ],

    'puente' => [
        // MISMO valor que PORTAL_PUENTE_SECRETO_OFICIOS en el .env del portal (32+ caracteres aleatorios).
        // Sin el, las rutas /interno/portal no existen (404).
        'secreto_portal' => env('ECOSISTEMA_PUENTE_SECRETO_PORTAL'),
        // Si se define (lista separada por comas), solo esas IP pueden llamar al puente.
        'ips' => array_values(array_filter(array_map('trim', explode(',', (string) env('ECOSISTEMA_PUENTE_IPS', ''))))),
        'ventana_segundos' => 300,
    ],
    // Temayin IA (chatbot con los manuales; cada persona usa su propia clave de IA). El widget de Temayin le pregunta por el
    // servidor (nunca desde el navegador), firmado con TEMAYIN_PUENTE_SECRETO_OFICIOS (el MISMO valor en el .env de Temayin; 32+
    // caracteres). Sin secreto el widget no se muestra.
    'temayin' => [
        'url' => rtrim((string) env('ECOSISTEMA_TEMAYIN_URL', 'https://temayin.zonaorientetm.tech'), '/'),
        'puente_url' => rtrim((string) (env('ECOSISTEMA_PUENTE_TEMAYIN_URL') ?: env('ECOSISTEMA_TEMAYIN_URL', 'https://temayin.zonaorientetm.tech')), '/'),
        'secreto' => env('TEMAYIN_PUENTE_SECRETO_OFICIOS'),
        // Portal: de ahi salen los tutoriales que cita Temayin.
        'portal_url' => rtrim((string) env('ECOSISTEMA_PORTAL_INICIO_URL', 'https://zonaorientetm.tech'), '/'),
        // Debe superar el tiempo que Temayin espera a la IA del proveedor (60 s).
        'timeout' => 70,
        'limite_por_minuto' => 6,
    ],
];
