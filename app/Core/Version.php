<?php

declare(strict_types=1);

namespace App\Core;

/** Versión del núcleo de neoSE. Fuente única de verdad. */
class Version
{
    private const CURRENT = '0.4.0';

    public static function getLastVersion(): string
    {
        return self::CURRENT;
    }
}
