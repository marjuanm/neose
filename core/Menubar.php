<?php

	declare(strict_types=1);
	namespace Core;
	
	use Core\Auth;
	use Core\Database;

	class Menubar
	{
		
		/*
      Purpose: Show a menubar on the current theme.
    */
    public static function drawMenubarfromID($id)
    {
      
    }
		
		/*
      Purpose: Show a menubar on the current theme.
    */
    public static function drawMenubarfromRole($role = "primary")
    {
			
			$currentRoute = strtolower(trim((string)($_GET["r"] ?? "home")));
			$currentRoute = preg_match("/^[a-z0-9_-]{1,64}$/", $currentRoute) ? $currentRoute : "home";
			
			$sql = "SELECT i.slug, i.title, ir.slug AS role, i.target, i.auth, i.url  
			FROM 
			((({menubar} AS mb INNER JOIN {menubar_role} AS mr ON mb.role=mr.id) 
			LEFT JOIN {menubar_items} AS i ON mb.id=i.parent_id) 
			LEFT JOIN {menubar_items_role} AS ir ON i.role=ir.id) 
			WHERE mr.slug = 'primary' 
			ORDER BY i.position ASC;";
			
			$menubar = Database::fetchAll($sql);
			
			foreach($menubar as $row) 
			{
				
				$itemSlug   = htmlspecialchars((string)($row["slug"] ?? ""), ENT_QUOTES, "UTF-8");
				$itemTitle  = htmlspecialchars((string)($row["title"] ?? ""), ENT_QUOTES, "UTF-8");
				$itemRole   = htmlspecialchars((string)($row["role"] ?? "other"), ENT_QUOTES, "UTF-8");
				$itemAuth   = (int)($row["auth"] ?? 0);

				$rawTarget  = (string)($row["target"] ?? "");
				$itemTarget = in_array($rawTarget, ["_self", "_blank"], true) ? $rawTarget : "";

				$rawUrl     = trim((string)($row["url"] ?? ""));
				$scheme     = strtolower((string)parse_url($rawUrl, PHP_URL_SCHEME));
				$safeUrl    = ($rawUrl === "" || in_array($scheme, ["http", "https", ""], true)) ? $rawUrl : "#";
				$itemUrl    = htmlspecialchars($safeUrl, ENT_QUOTES, "UTF-8");
				
				if(trim($itemTitle) != "")
				{
					//echo "itemrole=".$itemRole.", itemrole=".$itemRole."----";
					if(strtolower(trim($itemRole)) == "action")
						$slug = trim($itemSlug);
					elseif(strtolower(trim($itemRole)) == "other")
						$slug = trim($itemTarget);
					else
						$slug = trim($itemUrl);
					
					if($itemAuth == 0)
						echo "<a href='".Helpers::e(Helpers::url("index.php?r=".trim($slug)))."' class='".($currentRoute === $itemSlug ? "active" : "")."'>".trim($itemTitle)."</a>";
					else
					{
						
						if(Auth::check())
							echo "<a href='".Helpers::e(Helpers::url("index.php?r=".trim($slug)))."' class='".($currentRoute === $itemSlug ? "active" : "")."'>".trim($itemTitle)."</a>";
					
					}
					
				}
				
			}
      
    }

	}
	
?>