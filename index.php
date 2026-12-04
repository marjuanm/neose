<?php

	// This file is the heart of the system; it launches all the modules, and if an active theme is present, it loads the views from that theme.
	declare(strict_types=1);

	// Autoload
	spl_autoload_register(function (string $class): void {
		
    $map = [
        "Core\\"    => __DIR__."/core/",
        "Modules\\" => __DIR__."/modules/",
    ];
    
		foreach($map as $prefix => $dir) 
		{
			
			if(strncmp($class, $prefix, strlen($prefix)) === 0) 
			{
				
				$rel = substr($class, strlen($prefix));
        $file = $dir.str_replace("\\", "/", $rel).".php";
        if(is_file(trim($file))) require_once trim($file);
            
      }
			
    }
		
	});

	$config = require __DIR__."/config/config.php";

	use Core\Auth;
	use Core\Database;
	use Core\Helpers;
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
		
		http_response_code(500);
    exit("<h1>Database connection error</h1><p>Check the configuration in <code>config/config.php</code> and import <code>database.sql</code>.</p>");

	}
	
	$route = strtolower(trim((string)($_GET["r"] ?? "home")));
	$route = preg_match("/^[a-z0-9_-]{1,64}$/", $route) ? $route : "home";

	// Check if default theme exists, if fail no continue (default theme is required)
	if(!is_dir(__DIR__."/content/themes/default"))
		exit("<h1>Default theme not found</h1><p>The theme is missing from <i>content/themes/default</i>. Download from <a href='https://github.com/marjuanm/neose/tree/main/content/themes/default' target='_blank'>this link</a>, upload the files to that folder, and try again.</p>");
		
	// Set active theme (later can come from DB/config)
	Theme::setCurrentTheme("default" ?? "default");

	$pageTitle = "neoSE - Inicio";
	$view = "";
	
	// Load modules
	$routes = [
    "login" => [
			"title" => "Iniciar Sesión - neoSE",
      "handler" => function () use (&$view, &$pageTitle) {
				
        AuthModule::handleLogin();
        if(Auth::check()) Helpers::redirect("home");
        $pageTitle = "Iniciar Sesión - neoSE";
        $view = __DIR__."/views/login.php";
				
      },
    ],
    "register" => [
      "title" => "Registro - neoSE",
      "handler" => function () use (&$view) {
				
        if(Auth::check()) Helpers::redirect("home");
				if($_SERVER["REQUEST_METHOD"] === "POST") AuthModule::handleRegister();
				$view = Theme::getView("register.php", Theme::getCurrentThemeName());
				
      },
    ],
    "profile" => [
      "title" => "Mi Perfil - neoSE",
      "handler" => function () use (&$view) {
				
        if(!Auth::check()) Helpers::redirect("login");
				AuthModule::handleProfileUpdate();
        $view = __DIR__."/views/profile.php";
				
      },
    ],
    "logout" => [
      "is_action" => true,
      "handler" => function () {
				
        Auth::logout();
        Auth::initSession();
        Helpers::setFlash("info", "Has cerrado sesión.");
        Helpers::redirect("home");
				
      },
    ],
    "comment_add" => [
      "is_action" => true,
      "handler" => fn() => ArticleModule::addCommentAjax(),
    ],
    "admin_articles" => [
      "title" => "Gestión de Artículos - neoSE",
      "handler" => function () use (&$view, &$categories, &$allArticles) {
        
				if(!Auth::isAdmin()) Helpers::redirect("home");
				if($_SERVER["REQUEST_METHOD"] === "POST") ArticleModule::createArticle();
        $categories = Database::fetchAll("SELECT * FROM {categories} WHERE type = 'article'");
        $allArticles = Database::fetchAll(
          "SELECT a.*, c.name AS category_name FROM {articles} a LEFT JOIN {categories} c ON a.category_id = c.id ORDER BY a.created_at DESC"
        );
        $view = Theme::getView("admin_articles.php", Theme::getCurrentThemeName());
      
			},
    ],
    "admin_article_delete" => [
      "is_action" => true,
      "handler" => fn() => ArticleModule::deleteArticle((int)($_GET["id"] ?? 0)),
    ],
    "downloads_upload" => [
      "is_action" => true,
      "handler" => fn() => DownloadModule::upload($config),
    ],
    "download_file" => [
      "is_action" => true,
      "handler" => fn() => DownloadModule::serveFile((int)($_GET["id"] ?? 0)),
    ],
    "gallery_upload" => [
      "is_action" => true,
      "handler" => fn() => GalleryModule::upload($config),
    ],
    "article" => [
      "handler" => function () use (&$view, &$pageTitle, &$article, &$comments) {
        
				$slug = trim((string)($_GET["slug"] ?? ""));
        $article = $slug !== "" ? ArticleModule::getBySlug($slug) : null;

        if(!$article) 
				{
					
					Helpers::setFlash("danger", "Artículo no encontrado.");
          Helpers::redirect("home");
					
				}
				
				$pageTitle = $article["title"]." - neoSE";
        $comments = ArticleModule::getComments((int)$article["id"]);
        $view = Theme::getView("article.php", Theme::getCurrentThemeName());
				
      },
    ],
    "downloads" => [
      "title" => "Descargas - neoSE",
      "handler" => function () use (&$view, &$categories, &$downloads) {
				
				$categories = Database::fetchAll("SELECT * FROM {categories} WHERE type = 'download'");
        $downloads = DownloadModule::getAll();
        $view = Theme::getView("downloads.php", Theme::getCurrentThemeName());
      
			},
    ],
    "gallery" => [
      "title" => "Galería - neoSE",
      "handler" => function () use (&$view, &$categories, &$items) {
				
				$categories = Database::fetchAll("SELECT * FROM {categories} WHERE type = 'gallery'");
        $items = GalleryModule::getAll();
        $view = Theme::getView("gallery.php", Theme::getCurrentThemeName());
				
			},
    ],
    "home" => [
      "title" => "neoSE - Inicio",
      "handler" => function () use (&$view, &$activeCat, &$categories, &$articles) {
				
				$activeCat = isset($_GET["cat"]) ? (int)$_GET["cat"] : null;
        $categories = Database::fetchAll("SELECT * FROM {categories} WHERE type = 'article'");
        $articles = ArticleModule::getPublished($activeCat);
        $view = Theme::getView("home.php", Theme::getCurrentThemeName());
				
			},
    ],
	];
	
	// Future feature: optional hook for theme or plugin paths
	/*if(class_exists("PluginManager") && method_exists("PluginManager", "getRoutes")) 
	{
		
    foreach(PluginManager::getRoutes() as $extRoute => $extDef) 
		{
			
			$extKey = strtolower(trim((string)$extRoute));
			
			// Only register if it is a valid slug and does not overwrite internal routes
			if($extKey !== "" && !isset($routes[$extKey]) && preg_match("/^[a-z0-9_-]+$/", $extKey))
				$routes[$extKey] = $extDef;
        
    }
		
	}*/

	// If route fail load "home"
	if(!isset($routes[$route]))
	  $route = "home";
	
	$currentRoute = $routes[$route];

	if(!empty($currentRoute["title"]))
    $pageTitle = $currentRoute["title"];

	if(!empty($currentRoute["is_action"])) 
	{
    
		($currentRoute["handler"])();
    exit;

	}

	($currentRoute["handler"])();

	// Start render content
	ob_start();

	$viewPath = trim((string)$view);
	
	if($viewPath !== "" && is_file($viewPath)) 
    require $viewPath;
	else 
	{
    
		$arr = explode("/content/", $viewPath);
    
		if(count($arr) <= 1)
      echo "<h1>File not found</h1><p>The file (<i>'".htmlspecialchars(basename($viewPath), ENT_QUOTES, "UTF-8")."'</i>) ";
    else 
      echo "<h1>File not found</h1><p>The file (<i>'content/".htmlspecialchars(trim($arr[1]), ENT_QUOTES, "UTF-8")."'</i>) ";
    
    echo "is missing, please check your neoSE installation (base and themes, plugins and anothers).</p>";

	}

	// End theme render content
	$content = ob_get_clean();

	// Load current theme layout
	$themeName = basename((string)Theme::getCurrentThemeName());
	$baseDir = $viewPath !== "" ? dirname($viewPath) : __DIR__."/views";
	$layout = $baseDir."/layout.php";

	if(stripos($layout, "/themes/") === false)
    $layout = str_replace("/views/", "/content/themes/".$themeName."/", $layout);

	if(is_file(trim($layout)))
    require trim($layout);
	else 
    echo "<h1>File not found</h1><p>File is missing in the current theme or the default theme. Please check your theme's files or download a complete copy of the 'default' theme <a href='https://github.com/marjuanm/neose/tree/main/content/themes/default' target='_blank'>here</a>.</p>";

?>
