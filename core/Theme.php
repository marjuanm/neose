<?php

	declare(strict_types=1);
	namespace Core;

	class Theme
	{
		
		private $current_theme = "default";
	
	  /* Purpose: return current theme name, if fail then return default */
		public static function getCurrentThemeName(): string
		{
			return "default" ?? "default";
		}
		
		/* Purpose: return current theme path, if fail then return default theme path */
		public static function getCurrentThemePath(): string
		{

			$themeName = trim((string)($current_theme ?? "default"));
			$safeTheme = preg_replace("/[^a-zA-Z0-9_-]/", "", $themeName);
			$baseDir = dirname(__DIR__, 3);
			
			if(trim($safeTheme) !== "" && is_dir($baseDir."/content/themes/".trim($safeTheme)))
				$cssHref = "content/themes/".trim($safeTheme);
			else 
				$cssHref = "content/themes/default";
			
			return $cssHref;
	
		}
		
		/* Purpose: set current theme */
		public static function setCurrentTheme($theme)
		{
			
			if(trim($theme ?? "") == "")
				$current_theme = "default";
			else
				$current_theme = trim($theme);
			
		}
		
		/* Purpose: load view from theme, if fail then load view from default theme */
		public static function getView(string $viewName, string $currentTheme): string
		{
    
			// Sanitize the theme name to prevent traversal (../)
			$safeTheme = preg_replace("/[^a-zA-Z0-9_-]/", "", trim($currentTheme));
			$cleanView = ltrim(trim($viewName), "/");
			$themesBase = dirname(__DIR__)."/content/themes";

			// Check if theme exists
			if($safeTheme !== "" && is_dir($themesBase . "/" . $safeTheme)) 
			{
        
				$activeView = $themesBase."/".$safeTheme."/".$cleanView;
        if(is_file($activeView)) return $activeView;
      
			}
			
			// Fallback to default theme
      return $themesBase."/default/".$cleanView;

		}
		
	}
	
?>