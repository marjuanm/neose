<?php

use App\Core\Helpers;
use App\Core\Url;
?>
<h1>404 - Página no encontrada</h1>
<p>La página solicitada no existe en este servidor.</p>
<p><a href="<?= Helpers::e(Url::to('home')) ?>">Volver al inicio</a></p>
