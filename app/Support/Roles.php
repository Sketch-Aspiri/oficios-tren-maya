<?php

declare(strict_types=1);

namespace App\Support;

/** Mismos roles que el Dashboard, para que el portal los reparta igual. */
final class Roles
{
    public const JEFE_ZONA = 'Jefe de Zona';

    public const ADMINISTRADOR = 'Administrador';

    public const EDIFICIO = 'Edificio';

    public const ESTACION = 'Estación';

    public const PERSONAL = 'Personal';

    /** Ven y gestionan todos los oficios. */
    public const JEFATURA = [self::JEFE_ZONA, self::ADMINISTRADOR];

    /** Ven todo (lectura de zona). */
    public const ZONA = [self::JEFE_ZONA, self::ADMINISTRADOR, self::EDIFICIO];

    public const TODOS = [self::JEFE_ZONA, self::ADMINISTRADOR, self::EDIFICIO, self::ESTACION, self::PERSONAL];

    /** Clave que usa el portal para cada rol => nombre del rol aqui. */
    public const CLAVES = [
        'jefe_zona' => self::JEFE_ZONA,
        'administrador' => self::ADMINISTRADOR,
        'edificio' => self::EDIFICIO,
        'estacion' => self::ESTACION,
        'personal' => self::PERSONAL,
    ];
}
