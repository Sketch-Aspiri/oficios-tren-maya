<?php

/*
 * Reglas de folio. Mismo formato que el control de asistencia del Dashboard
 * (config/asistencia_documentos.php): estacion `T.M.M./RR.HH./23PMO/00340/2026`,
 * zona `TM/UAI/CGGIF/DGTZO/00012/2026`.
 */
return [
    'folio' => [
        'zona_prefijo' => env('OFICIOS_FOLIO_ZONA_PREFIJO', 'TM/UAI/CGGIF/DGTZO/'),
        'estacion_prefijo' => env('OFICIOS_FOLIO_ESTACION_PREFIJO', 'T.M.M./RR.HH./'),
        'digitos' => 5,
    ],

    'adjuntos' => [
        'disco' => 'local',
        'carpeta' => 'oficios',
        'max_kb' => 15360,
        'extensiones' => ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'],
    ],
];
