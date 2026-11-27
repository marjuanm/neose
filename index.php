<?php

	declare(strict_types=1);

	// Autoload
	spl_autoload_register(function (string $class): void {
    $map = [
        "Core\\"    => __DIR__ . "/core/",
        "Modules\\" => __DIR__ . "/modules/",
    ];
    
		foreach($map as $prefix => $dir) 
		{
			
			if(strncmp($class, $prefix, strlen($prefix)) === 0) 
			{
				
				$rel = substr($class, strlen($prefix));
        $file = $dir . str_replace("\\", "/", $rel) . ".php";
        if(is_file($file)) require_once $file;
            
      }
    }
		
	});

	$config = require __DIR__ . "/config/config.php";

	use Core\Auth;
	use Core\Database;
	use Core\Helpers;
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

	// Actions
  switch($route) 
	{
    
		case "login":
        AuthModule::handleLogin();
        break;
    case "register":
        AuthModule::handleRegister();
        break;
    case "profile":
        AuthModule::handleProfileUpdate();
        break;
    case "logout":
        Auth::logout();
        Auth::initSession();
        Helpers::setFlash("info", "Has cerrado sesión.");
        Helpers::redirect("home");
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
	
	// Render content
	ob_start();
	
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
        require __DIR__ . "/views/article.php";
        break;

    case "login":
        if (Auth::check()) Helpers::redirect("home");
        $pageTitle = "Iniciar Sesión - neoSE";
        require __DIR__ . "/views/login.php";
        break;

    case "register":
        if (Auth::check()) Helpers::redirect("home");
        $pageTitle = "Registro - neoSE";
        require __DIR__ . "/views/register.php";
        break;

    case "profile":
        if (!Auth::check()) Helpers::redirect("login");
        $pageTitle = "Mi Perfil - neoSE";
        require __DIR__ . "/views/profile.php";
        break;

    case "admin_articles":
        if (!Auth::isAdmin()) Helpers::redirect("home");
        $categories = Database::fetchAll("SELECT * FROM {categories} WHERE type = 'article'");
        $allArticles = Database::fetchAll(
            "SELECT a.*, c.name AS category_name FROM {articles} a LEFT JOIN {categories} c ON a.category_id = c.id ORDER BY a.created_at DESC"
        );
        $pageTitle = "Gestión de Artículos - neoSE";
        require __DIR__ . "/views/admin_articles.php";
        break;

    case "downloads":
        $categories = Database::fetchAll("SELECT * FROM {categories} WHERE type = 'download'");
        $downloads = DownloadModule::getAll();
        $pageTitle = "Descargas - neoSE";
        require __DIR__ . "/views/downloads.php";
        break;

    case "gallery":
        $categories = Database::fetchAll("SELECT * FROM {categories} WHERE type = 'gallery'");
        $items = GalleryModule::getAll();
        $pageTitle = 'Galería - neoSE';
        require __DIR__ . '/views/gallery.php';
        break;

    case "home":
    default:
        $activeCat = isset($_GET['cat']) ? (int)$_GET['cat'] : null;
        $categories = Database::fetchAll("SELECT * FROM {categories} WHERE type = 'article'");
        $articles = ArticleModule::getPublished($activeCat);
        $pageTitle = "neoSE - Inicio";
        require __DIR__ . "/views/home.php";
        break;

	}
	
	$content = ob_get_clean();

	require __DIR__ . "/views/layout.php";
	
?>
