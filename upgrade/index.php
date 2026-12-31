<?php

declare(strict_types=1);

/*
 neoSE — Punto de entrada web del actualizador (/upgrade/index.php).

 El código real vive en app/Actions/Upgrade/index.php (núcleo, no accesible
 directamente por HTTP). Este archivo solo carga el autoload y delega en él.

 Alternativa por consola (sin servidor web):
   php app/Actions/Upgrade/index.php [--force] [--save-config]
*/

require dirname(__DIR__) . '/autoload.php';
require dirname(__DIR__) . '/app/Actions/Upgrade/index.php';
