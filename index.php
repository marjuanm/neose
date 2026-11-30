<?php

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
	
	$route = (string)($_GET["r"] ?? "home");

	// Admin actions
  switch($route) 
	{
    
		case "login":
		
        AuthModule::handleLogin();
				
				if(Auth::check()) Helpers::redirect("home");
        $pageTitle = "Iniciar Sesión - neoSE";
        $view = __DIR__."/views/login.php";

        break;

    case "register":
        AuthModule::handleRegister();
        break;
    
		case "profile":
		
        AuthModule::handleProfileUpdate();
				
				if(!Auth::check()) Helpers::redirect("login");
        $pageTitle = "Mi Perfil - neoSE";
        $view = __DIR__."/views/profile.php";
				
        break;

    case "logout":
		
        Auth::logout();
        Auth::initSession();
        Helpers::setFlash("info", "Has cerrado sesión.");
        Helpers::redirect("home");
				
				break;
				
    case "comment_add":
        ArticleModule::addCommentAjax();
        break;
    case "admin_articles":
        ArticleModule::createArticle();
        break;
    case "admin_article_delete":
        ArticleModule::deleteArticle((int)($_GET["id"] ?? 0));
        break;
    case "downloads_upload":
        DownloadModule::upload($config);
        break;
    case "download_file":
        DownloadModule::serveFile((int)($_GET["id"] ?? 0));
        break;
    case "gallery_upload":
        GalleryModule::upload($config);
        break;

	}
	
	// Start theme render content
	ob_start();
	
	// Get current theme
  Theme::setCurrentTheme("default");
	
	// Theme sections actions
	switch($route) 
	{
    
		case "article":
        $slug = (string)($_GET["slug"] ?? "");
        $article = ArticleModule::getBySlug($slug);
        if (!$article) {
            Helpers::setFlash("danger", "Artículo no encontrado.");
            Helpers::redirect("home");
        }
        $comments = ArticleModule::getComments((int)$article["id"]);
        $pageTitle = $article["title"] . " - neoSE";
        $view = getView("article.php", Theme::getCurrentThemeName());
        break;

    case "register":
        if (Auth::check()) Helpers::redirect("home");
        $pageTitle = "Registro - neoSE";
        $view = getView("register.php", Theme::getCurrentThemeName());
        break;

    case "admin_articles":
        if (!Auth::isAdmin()) Helpers::redirect("home");
        $categories = Database::fetchAll("SELECT * FROM {categories} WHERE type = 'article'");
        $allArticles = Database::fetchAll(
            "SELECT a.*, c.name AS category_name FROM {articles} a LEFT JOIN {categories} c ON a.category_id = c.id ORDER BY a.created_at DESC"
        );
        $pageTitle = "Gestión de Artículos - neoSE";
        $view = getView("admin_articles.php", Theme::getCurrentThemeName());
        break;

    case "downloads":
        $categories = Database::fetchAll("SELECT * FROM {categories} WHERE type = 'download'");
        $downloads = DownloadModule::getAll();
        $pageTitle = "Descargas - neoSE";
        $view = getView("downloads.php", Theme::getCurrentThemeName());
        break;

    case "gallery":
        $categories = Database::fetchAll("SELECT * FROM {categories} WHERE type = 'gallery'");
        $items = GalleryModule::getAll();
        $pageTitle = 'Galería - neoSE';
        $view = getView('gallery.php', Theme::getCurrentThemeName());
        break;

    case "home": // home
		
			$activeCat = isset($_GET['cat']) ? (int)$_GET['cat'] : null;
      $categories = Database::fetchAll("SELECT * FROM {categories} WHERE type = 'article'");
      $articles = ArticleModule::getPublished($activeCat);

			$view = Theme::getView("home.php",Theme::getCurrentThemeName());
	
      break;
			
		default:

	}
	
	require trim($view);
	
	// End theme render content
	$content = ob_get_clean();

	// Load current theme
	$layout = dirname(trim($view))."/layout.php";
	
	if(strpos("/themes/", strtolower(trim($layout))) <= 0)
		$layout = str_replace("/views/", "/content/themes/".Theme::getCurrentThemeName()."/", trim($layout));

	require trim($layout);
	
?>
