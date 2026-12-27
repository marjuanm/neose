<?php

	/*
    neoSE is a complete rewrite of SePortal, recreating its functionality.
    Original file name: Theme.php
		Copyright (C) 2026 neoSE & contributors.
    Licensed under GPL-3.0, see the license file on the root project structure for more information.

	*/

	declare(strict_types=1);
	namespace Core;

	class Theme
	{
		
		private static string $currentTheme = "default";
	
	  /*
      Purpose: Return current active theme name, falling back to default.
    */
    public static function getCurrentThemeName(): string
    {
      return self::$currentTheme !== "" ? self::$currentTheme : "default";
    }
		
		/*
      Purpose: Return relative public path to the active theme folder (or default).
    */
		public static function getCurrentThemePath(): string
		{
        
			$themeName = self::getCurrentThemeName();
      $baseDir = dirname(__DIR__);

      if(is_dir($baseDir."/content/themes/".$themeName))
				return "content/themes/".$themeName;
      else
				return "content/themes/default";
			
    }
		
		/*
      Purpose: Set current active theme name after sanitizing it.
    */
		public static function setCurrentTheme(?string $theme): void
    {
        
			$safeTheme = preg_replace("/[^a-zA-Z0-9_-]/", "", trim((string)($theme ?? "")));
      $themesBase = dirname(__DIR__)."/content/themes";

      if($safeTheme !== "" && is_dir($themesBase."/".$safeTheme))
				self::$currentTheme = $safeTheme;
      else
        self::$currentTheme = "default";
        
    }
	
		/*
      Purpose: Return relative public URL path for a theme asset (e.g. styles.css) with fallback to default.
    */
    public static function getAssetPath(string $assetName): string
    {
        
			$cleanAsset = ltrim(str_replace(["..", "\\"], ["", "/"], trim($assetName)), "/");
      $themeName = self::getCurrentThemeName();
      $baseDir = dirname(__DIR__);

      $activeAsset = "content/themes/".$themeName."/".$cleanAsset;
        
			if($cleanAsset !== "" && is_file($baseDir."/".$activeAsset))
			  return $activeAsset;
			else
				return "content/themes/default/".$cleanAsset;
    
		}
		
		/*
      Purpose: Resolve view path from active theme, falling back to default theme.
    */
    public static function getView(string $viewName, ?string $currentTheme = null): string
    {
        
			$targetTheme = $currentTheme !== null
				? (string)preg_replace("/[^a-zA-Z0-9_-]/", "", trim($currentTheme))
        : self::getCurrentThemeName();

      $cleanView = ltrim(str_replace(["..", "\\"], ["", "/"], trim($viewName)), "/");
      $themesBase = dirname(__DIR__)."/content/themes";

      if($targetTheme !== "" && is_dir($themesBase."/".$targetTheme)) 
			{
				
				$activeView = $themesBase."/".$targetTheme."/".$cleanView;
				
				if($cleanView !== "" && is_file($activeView)) 
					return $activeView;
				else
					return $themesBase."/default/".$cleanView;
      
      }
			else
				return $themesBase."/default/".$cleanView;
			
    }

	}
	
?>