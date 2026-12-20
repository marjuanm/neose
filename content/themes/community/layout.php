<?php

	use Core\Auth;
	use Core\Helpers;
	use Core\Theme;
	use Core\Menubar;
	use Core\Version;
	
	$flash = Helpers::getFlash();
		
	$currentRoute = strtolower(trim((string)($_GET["r"] ?? "home")));
	$currentRoute = preg_match("/^[a-z0-9_-]{1,64}$/", $currentRoute) ? $currentRoute : "home";
	$username = (string)(Auth::user()["username"] ?? "");

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php
    
			$cleanTitle = trim((string)($pageTitle ?? ""));
    
			if($cleanTitle === "") 
			{
        
				if(strtolower(trim($currentRoute)) === "home")
					echo "Inicio";
        else
          echo "neoSE Portal";
      
			} 
			else
        echo Helpers::e($cleanTitle);
    
		?></title>
    <link rel="stylesheet" href="<?php 
		
			if(is_file(Theme::getCurrentThemePath()."/style.css"))
				echo Theme::getCurrentThemePath()."/style.css"; 
			else
				echo "content/themes/default/style.css"; 		
		
		?>">
		<!-- Classic icon (.ico) -->
		<link rel="icon" href="<?= Helpers::e(Helpers::url("favicon.ico")) ?>" sizes="any">
		<!-- Several sizes -->
		<link rel="icon" type="image/png" sizes="16x16" href="<?= Helpers::e(Helpers::url("assets/icons/favicon-16x16.png")) ?>">
		<link rel="icon" type="image/png" sizes="32x32" href="<?= Helpers::e(Helpers::url("assets/icons/favicon-32x32.png")) ?>">
		<link rel="icon" type="image/png" sizes="48x48" href="<?= Helpers::e(Helpers::url("assets/icons/favicon-48x48.png")) ?>">
		<link rel="icon" type="image/png" sizes="64x64" href="<?= Helpers::e(Helpers::url("assets/icons/favicon-64x64.png")) ?>">
		<!-- Shortcuts iOS / iPadOS -->
		<link rel="apple-touch-icon" sizes="180x180" href="<?= Helpers::e(Helpers::url("assets/icons/apple-touch-icon.png")) ?>">
		<!-- Big sizes on Android / PWA -->
		<link rel="icon" type="image/png" sizes="192x192" href="<?= Helpers::e(Helpers::url("assets/icons/android-chrome-192x192.png")) ?>">
		<link rel="icon" type="image/png" sizes="512x512" href="<?= Helpers::e(Helpers::url("assets/icons/android-chrome-512x512.png")) ?>">
</head>
<body>

<!-- Header -->
<header class="navbar">
		<div class="container nav-container">
        <a href="<?= Helpers::e(Helpers::url("index.php?r=home")) ?>" class="brand"><img src="<?= Helpers::e(Helpers::url("assets/images/logo.png")) ?>" border="0" alt="Logo" style="height: 65px; width: auto;"></a>
        
				<!-- Menubar -->
				<button class="nav-toggle" id="navToggle" aria-label="Abrir menú" style="margin-bottom: 4px;">&#9776;</button>
        <nav class="nav-menu" id="navMenu">
					
					<?= Menubar::drawMenubarfromRole("primary") ?>
					
					<!-- Administrative menubar -->
					<?php if(Auth::check()): ?>
						<a href="<?= Helpers::e(Helpers::url("index.php?r=profile")) ?>" class="<?= $currentRoute === "profile" ? "active" : "" ?>">Perfil (<?= Helpers::e($username) ?>)</a>
            <a href="<?= Helpers::e(Helpers::url("index.php?r=logout")) ?>" class="btn-outline">Salir</a>
          <?php else: ?>
            <a href="<?= Helpers::e(Helpers::url("index.php?r=login")) ?>" class="<?= $currentRoute === "login" ? "active" : "" ?>">Entrar</a>
            <a href="<?= Helpers::e(Helpers::url("index.php?r=register")) ?>" class="<?= $currentRoute === "register" ? "active" : "" ?>">Registro</a>
          <?php endif; ?>
					<!-- Administrative menubar -->
					
				</nav>
				<!-- Menubar -->

				<!--<nav class="nav-menu" id="navMenu" style="padding-right: 20px;">
            <a href="<?= Helpers::e(Helpers::url("index.php?r=home")) ?>" class="<?= $currentRoute === "home" ? "active" : "" ?>">Artículos</a>
            <a href="<?= Helpers::e(Helpers::url("index.php?r=downloads")) ?>" class="<?= $currentRoute === "downloads" ? "active" : "" ?>">Descargas</a>
            <a href="<?= Helpers::e(Helpers::url("index.php?r=gallery")) ?>" class="<?= $currentRoute === "gallery" ? "active" : "" ?>">Galería</a>
            <?php if(Auth::isAdmin()): ?>
                <a href="<?= Helpers::e(Helpers::url("index.php?r=admin_articles")) ?>" class="<?= $currentRoute === "admin_articles" ? "active" : "" ?>">Gestionar</a>
            <?php endif; ?>
            <?php if (Auth::check()): ?>
                <a href="<?= Helpers::e(Helpers::url("index.php?r=profile")) ?>" class="<?= $currentRoute === "profile" ? "active" : "" ?>">Perfil (<?= Helpers::e($username) ?>)</a>
                <a href="<?= Helpers::e(Helpers::url("index.php?r=logout")) ?>" class="btn-outline">Salir</a>
            <?php else: ?>
                <a href="<?= Helpers::e(Helpers::url("index.php?r=login")) ?>" class="<?= $currentRoute === "login" ? "active" : "" ?>">Entrar</a>
                <a href="<?= Helpers::e(Helpers::url("index.php?r=register")) ?>" class="<?= $currentRoute === "register" ? "active" : "" ?>">Registro</a>
            <?php endif; ?>
        </nav>-->
		
    </div>
</header>
<!-- Header -->

<main class="container main-content">
    <?php if ($flash): ?>
        <div class="alert alert-<?= Helpers::e($flash["type"]) ?>">
            <?= Helpers::e($flash["message"]) ?>
        </div>
    <?php endif; ?>

		<!-- render content -->

    <?= $content ?>
		
		<!-- render content -->
		
</main>

<footer class="footer">
    <div class="container">
        Powered by <strong>neoSE</strong> <?= Helpers::e(Version::getLastVersion()) ?><br>
        <p>&copy; <?php
        
            $initialyear = 2026;
            $curryear = date("Y");
            echo ((int)$initialyear === (int)$curryear) ? $curryear : $initialyear . " - " . $curryear;
            
        ?> neoSE &amp; contributors</p>
    </div>
</footer>

<!-- Modal Lightbox para Galería -->
<div class="lightbox" id="lightbox" aria-hidden="true">
    <button class="lightbox-close" id="lightboxClose" aria-label="Cerrar">&times;</button>
    <div class="lightbox-content">
        <img src="" alt="" id="lightboxImg">
        <p id="lightboxCaption"></p>
    </div>
</div>

<script src="<?= Helpers::e(Helpers::url("assets/js/app.js")) ?>"></script>
</body>
</html>
