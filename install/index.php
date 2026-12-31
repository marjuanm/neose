<?php

declare(strict_types=1);

/*
 neoSE — Punto de entrada web del instalador (/install/index.php).

 El código real vive en app/Actions/Install/index.php (carpeta del núcleo,
 no accesible directamente por HTTP). Este archivo solo carga el autoload
 y delega en él.
*/

require dirname(__DIR__) . '/autoload.php';
require dirname(__DIR__) . '/app/Actions/Install/index.php';
