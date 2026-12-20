<?php

  /*
    neoSE is a complete rewrite of SePortal, recreating its functionality.
    Original file name: index.php
		Copyright (C) 2026 neoSE & contributors.
    Licensed under GPL-3.0, see the license file on the root project structure for more information.

	*/ 

	// This file is the heart of the system; it launches all the modules, and if an active theme is present, it loads the views from that theme.
	declare(strict_types=1);

	// Autoload
	spl_autoload_register(function (string $class): void {
    
		$map = [
			"Core\\"    => __DIR__."/core/",
			"Modules\\" => __DIR__."/modules/",
		];

		foreach($map as $prefix => $dir) {
        
			if(strncmp($class, $prefix, strlen($prefix)) === 0) 
			{
			
				$rel  = substr($class, strlen($prefix));
				$file = $dir.str_replace("\\", "/", $rel).".php";
				$file = trim($file);
            
				if(is_file($file)) 
				  require_once $file;

			}
		
		}
	
	});

	$config = require __DIR__."/config/config.php";

	use Core\Auth;
	use Core\Database;
	use Core\Helpers;
	use Core\RouteRegistry;
	use Core\Theme;
	use Modules\ArticleModule;
	use Modules\AuthModule;
	use Modules\DownloadModule;
	use Modules\GalleryModule;

	Auth::initSession();

	try 
	{
    Database::connect($config["db"], $config["tables_prefix"] ?? "");
	} 
	catch(Throwable $e) 
	{
		
		error_log("neoSE DB error: ".$e->getMessage());
    http_response_code(500);
    exit("<h1>Database connection error</h1><p>Check the configuration in <code>config/config.php</code> and import <code>database.sql</code>.</p>");

	}

	// unset $config
	unset($config);

	$route = strtolower(trim((string)($_GET["r"] ?? "home")));
	$route = preg_match("/^[a-z0-9_-]{1,64}$/", $route) ? $route : "home";

	// Check if default theme exists, if fail no continue (default theme is required)
	if(!is_dir(__DIR__."/content/themes/default"))
    exit("<h1>Default theme not found</h1><p>The theme is missing from <i>content/themes/default</i>. Download from <a href='https://github.com/marjuanm/neose/tree/main/content/themes/default' target='_blank'>this link</a>, upload the files to that folder, and try again.</p>");

	// Set active theme (later can come from DB/config)
	$currentTheme = "community";
	Theme::setCurrentTheme(trim($currentTheme) !== "" ? trim($currentTheme) : "default");

	$router = new RouteRegistry();

	// Isolated context for views and layout (avoids loose variables in the global scope)
	$ctx = [
    "view"        => "",
    "pageTitle"   => "",
    "activeCat"   => null,
    "categories"  => [],
    "articles"    => [],
    "article"     => null,
    "comments"    => [],
    "downloads"   => [],
		"gallery"   	=> [],
    "items"       => [],
    "allArticles" => [],
	];

	// Isolated helper for including templates without exposing internal core variables
	$renderTemplate = static function (string $templatePath, array $vars): void {
    extract($vars, EXTR_SKIP);
    require $templatePath;
	};

	// 1. Explicit routes (actions, routes involving logic/database, or routes registered by plugins)
	$router->register("login", [
    "title"		=> "Iniciar Sesión - neoSE",
    "handler" => static function (array &$ctx): void {
			
      AuthModule::handleLogin();
      if(Auth::check()) Helpers::redirect("home");
      $ctx["pageTitle"] = "Iniciar Sesión - neoSE";
      $ctx["view"]      = __DIR__."/views/login.php";
				
    },
	]);

	$router->register("register", [
    "title"   => "Registro - neoSE",
    "handler" => static function (array &$ctx): void {
        
			if(Auth::check()) Helpers::redirect("home");
      if($_SERVER["REQUEST_METHOD"] === "POST") AuthModule::handleRegister();
      $ctx["view"] = Theme::getView("register.php", Theme::getCurrentThemeName());
			
    },	
	]);

	$router->register("profile", [
    "title"   => "Mi Perfil - neoSE",
    "handler" => static function (array &$ctx): void {
        
			if(!Auth::check()) Helpers::redirect("login");
      AuthModule::handleProfileUpdate();
      $ctx["view"] = __DIR__."/views/profile.php";
			
    },
	]);

	$router->register("logout", [
    "is_action" => true,
    "handler"   => static function (): void {
        
			Auth::logout();
      Auth::initSession();
      Helpers::setFlash("info", "Has cerrado sesión.");
      Helpers::redirect("home");
			
    },
	]);

	$router->register("admin_articles", [
    "title"   => "Gestión de Artículos - neoSE",
    "handler" => static function (array &$ctx): void {
        
			if(!Auth::isAdmin()) Helpers::redirect("home");
      if($_SERVER["REQUEST_METHOD"] === "POST") ArticleModule::createArticle();
        
      $ctx["categories"]  = Database::fetchAll("SELECT * FROM {categories} WHERE type = 'article'");
      $ctx["allArticles"] = Database::fetchAll("SELECT a.*, c.name AS category_name FROM {articles} a LEFT JOIN {categories} c ON a.category_id = c.id ORDER BY a.created_at DESC");
      $ctx["view"] = Theme::getView("admin_articles.php", Theme::getCurrentThemeName());
    
		},
	]);

	$router->register("article", [
    "handler" => static function (array &$ctx): void {
        
			$slug    = trim((string)($_GET["slug"] ?? ""));
      $article = $slug !== "" ? ArticleModule::getBySlug($slug) : null;

      if(!$article) 
			{
				
				Helpers::setFlash("danger", "Artículo no encontrado.");
        Helpers::redirect("home");
        
			}

      $ctx["pageTitle"] = $article["title"]." - neoSE";
      $ctx["article"]   = $article;
      $ctx["comments"]  = ArticleModule::getComments((int)$article["id"]);
      $ctx["view"]      = Theme::getView("article.php", Theme::getCurrentThemeName());
    
		},
	]);

	$router->register("downloads", [
    "title"   => "Descargas - neoSE",
    "handler" => static function (array &$ctx): void {
        
			//$ctx["categories"] = Database::fetchAll("SELECT * FROM {categories} WHERE type = 'download'");
      //$ctx["downloads"]  = DownloadModule::getAll();
      $ctx["view"]       = Theme::getView("downloads.php", Theme::getCurrentThemeName());
    
		},

	]);

	$router->register("gallery", [
    "title"   => "Galería - neoSE",
    "handler" => static function (array &$ctx): void {
        
			//$ctx["categories"] = Database::fetchAll("SELECT * FROM {categories} WHERE type = 'gallery'");
      //$ctx["items"]      = GalleryModule::getAll();
      $ctx["view"]       = Theme::getView("gallery.php", Theme::getCurrentThemeName());
    
		},
	]);

	$router->register("home", [
    "handler" => static function (array &$ctx): void {
        
			$activeCat           = isset($_GET["cat"]) ? (int)$_GET["cat"] : null;
      $ctx["activeCat"]  = $activeCat;
      $ctx["categories"] = Database::fetchAll("SELECT * FROM {categories} WHERE type = 'article'");
      $ctx["articles"]   = ArticleModule::getPublished($activeCat);
      $ctx["view"]       = Theme::getView("home.php", Theme::getCurrentThemeName());
			
    },
	]);

	// 2. If the route is not explicitly registered, look for a theme view matching the route
	if(!$router->has($route)) 
	{
    
		$themeView = Theme::getView($route.".php", Theme::getCurrentThemeName());
    $ctx["view"] = ($themeView !== null && is_file($themeView)) ? $themeView : "home";

	}

	// 3. Execute route if registered
	try 
	{
    
		if($router->has($route))
        $router->dispatch($route, $ctx);

	} 
	catch(Throwable $e) 
	{
    
		error_log("neoSE route error [{$route}]: ".$e->getMessage());
    http_response_code(500);
    exit("<h1>Internal Server Error</h1><p>An unexpected error occurred while processing the request.</p>");

	}

	// Start render content
	ob_start();

	$viewPath = trim((string)($ctx["view"] ?? ""));

	if($viewPath !== "" && is_file($viewPath))
    $renderTemplate($viewPath, $ctx);
  else 
	{
    
		$jump = false;

    if($viewPath === "")
      echo "<h1>File not found</h1><p>The file (<i>'".htmlspecialchars($route, ENT_QUOTES, "UTF-8").".php'</i>) ";
    else 
		{
			
			if(strtolower($viewPath) !== "home") 
			{
				
				$arr = explode("/", $viewPath);
				
        if(count($arr) <= 1) 
					echo "<h1>File not found</h1><p>The file (<i>'".htmlspecialchars($viewPath, ENT_QUOTES, "UTF-8")."'</i>) ";
        else
          echo "<h1>File not found</h1><p>The file (<i>'".htmlspecialchars($arr[count($arr) - 1], ENT_QUOTES, "UTF-8")."'</i>) ";
            
      } 
			else
				$jump = true;
        
    }

    if($jump === false)
      echo "is missing, please check your neoSE installation (base and themes, plugins and anothers).</p>";
    else 
		{
			
			$notFoundView = Theme::getView("404.php", Theme::getCurrentThemeName());

      if($notFoundView !== null && $notFoundView !== "" && is_file($notFoundView)) 
			{
				
				$viewPath = $notFoundView;
        $renderTemplate($viewPath, $ctx);
        
			} 
			else 
			{
				
				http_response_code(404);
        echo "<h1>404 - Page Not Found</h1><p>The requested view (<i>'404.php'</i>) is missing in the current and default themes.</p>";
        
			}
    
		}

	}

	// End theme render content
	$content = ob_get_clean();

	// Load current theme layout
	$themeName = basename((string)Theme::getCurrentThemeName());
	$baseDir   = ($viewPath !== "" && strtolower($viewPath) !== "home") ? dirname($viewPath) : __DIR__."/views";
	$layout    = $baseDir."/layout.php";

	if(stripos($layout, "/themes/") === false)
    $layout = str_replace("/views/", "/content/themes/".$themeName."/", $layout);

	if(strtolower(trim($layout)) === "./layout.php") 
    $layout = __DIR__."/content/themes/".$themeName."/layout.php";

	$layout = trim($layout);
	
	if(is_file($layout)) 
    $renderTemplate($layout, array_merge($ctx, ["content" => $content]));
  else 
    echo "<h1>File not found</h1><p>File is missing in the current theme or the default theme. Please check your theme's files or download a complete copy of the 'default' theme <a href='https://github.com/marjuanm/neose/tree/main/content/themes/default' target='_blank'>here</a>.</p>";

?>