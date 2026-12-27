<?php

	/*
    neoSE is a complete rewrite of SePortal, recreating its functionality.
    Original file name: Menubar.php
		Copyright (C) 2026 neoSE & contributors.
    Licensed under GPL-3.0, see the license file on the root project structure for more information.

	*/

	declare(strict_types=1);
	namespace Core;
	
	use Core\Auth;
	use Core\Database;
	use Core\Helpers;

	class Menubar
	{
		
		/*
      Purpose: Show a menubar on the current theme.
    */
    public static function MenubarfromID($id = 0): void
    {
			self::drawMenubar("id", (string)$id);
		}
		
		/*
      Purpose: Show a menubar on the current theme.
    */
    public static function MenubarfromRole(string $role = "primary"): void
		{
			self::drawMenubar("role", $role);
		}
		
		/*
      Purpose: Show menu items list
    */
    private static function drawMenubar(string $mode, string $lookup): void
    {
        
			$currentRoute = strtolower(trim((string)($_GET["r"] ?? "home")));
      $currentRoute = preg_match("/^[a-z0-9_-]{1,64}$/", $currentRoute) ? $currentRoute : "home";

      $baseSql = "SELECT i.slug, i.title, ir.slug AS role, i.target, i.auth, i.url
        FROM ((({menubar} AS mb
        INNER JOIN {menubar_role} AS mr ON mb.role = mr.id)
        LEFT JOIN {menubar_items} AS i ON mb.id = i.parent_id)
        LEFT JOIN {menubar_items_role} AS ir ON i.role = ir.id)";

      if($mode === "id") 
			{
				
				$sql = $baseSql . " WHERE mb.id = ? ORDER BY i.position ASC";
				$type = "i";
				$params = [(int)$lookup];
				
			} 
			else 
			{
				
				$sql = $baseSql . " WHERE mr.slug = ? ORDER BY i.position ASC";
        $type = "s";
        $params = [$lookup];
        
			}

      $menubar = Database::fetchAll($sql, $type, $params);

      foreach($menubar as $row) 
			{
				
				$itemTitle = trim((string)($row["title"] ?? ""));
				if($itemTitle === "") continue;
				
				$itemAuth = (int)($row["auth"] ?? 0);
				if($itemAuth !== 0 && !Auth::check()) continue;
				
				$itemRole = strtolower(trim((string)($row["role"] ?? "")));
				if(!in_array($itemRole, ["action", "other", "custom_link"], true)) continue;
				
				$itemSlug = trim((string)($row["slug"] ?? ""));

        $rawTarget  = trim((string)($row["target"] ?? ""));
				$itemTarget = "";
				
				if($rawTarget !== "") 
				{
					
					$parts = explode("/", trim($rawTarget, "/"));
					$itemTarget = trim((string)end($parts));
					
				}

        $targetAttr = "";
				$activeClass = "";

        if($itemRole === "custom_link") 
				{
					
					$rawUrl = trim((string)($row["url"] ?? ""));
					$scheme = strtolower((string)parse_url($rawUrl, PHP_URL_SCHEME));
					
					if($rawUrl === "" || !in_array($scheme, ["http", "https"], true))
					  continue;
					
					$href = $rawUrl;
					$targetAttr = " target='_blank' rel='noopener noreferrer'";
					
				} 
				else 
				{
					
					if($itemSlug === "") continue;
					$relativeUrl = "index.php?r=" . urlencode($itemSlug);
					
					if($itemRole === "other" && $itemTarget !== "")
					  $relativeUrl .= "&slug=" . urlencode($itemTarget);
					
					$href = Helpers::url($relativeUrl);
					$activeClass = ($currentRoute === strtolower($itemSlug)) ? " class='active'" : "";
					
				}
				
				echo "<a href='" . Helpers::e($href) . "'" . $activeClass . $targetAttr . ">"
          . Helpers::e($itemTitle)
          . "</a>";
					
			}
			
    }

	}
	
?>