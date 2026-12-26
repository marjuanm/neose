<?php

use App\Core\Helpers;
use App\Core\Url;
?>
<div class="card" style="text-align:center;padding:3rem 1rem">
    <h1 style="font-size:3rem;margin:0">404</h1>
    <h2>Página no encontrada</h2>
    <p class="muted">La página solicitada no existe en este portal.</p>
    <p><a class="btn-primary" href="<?= Helpers::e(Url::to('home')) ?>">Volver al inicio</a></p>
</div>
