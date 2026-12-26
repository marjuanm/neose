<?php

declare(strict_types=1);

/*
 neoSE is a complete rewrite of SePortal, recreating its functionality.
 Original file name: autoload.php
 Copyright (C) 2026 neoSE & contributors.
 Licensed under GPL-3.0, see the LICENSE file on the root project structure.
*/

// Autoload PSR-4 simplificado: namespace App\ -> carpeta app/
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';

    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file     = __DIR__ . '/app/' . str_replace('\\', '/', $relative) . '.php';

    if (is_file($file)) {
        require_once $file;
    }
});
