<?php

	declare(strict_types=1);
	namespace Core;

	class Auth
	{
  
		public static function initSession(): void
		{
        
			if(session_status() === PHP_SESSION_NONE) 
			{
			
				$customSessionPath = __DIR__."/../sessions";
			
				if(!is_dir($customSessionPath)) 
				{
				
					@mkdir($customSessionPath, 0700, true);
					@file_put_contents($customSessionPath."/.htaccess", "Require all denied\n");
            
				}
			
				// Attempt to save the session in this folder; if that fails, it will be saved in the default folder.
				if(is_dir($customSessionPath) && is_writable($customSessionPath)) 
					session_save_path($customSessionPath);

				$maxLifetime = 3600 * 6;
				ini_set("session.gc_maxlifetime", (string)$maxLifetime);

				session_set_cookie_params([
					"lifetime" => $maxLifetime,
					"path" => "/",
					"httponly" => true,
					"samesite" => "Lax",
					"secure" => isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] === "on"
				]);

				session_name("neoSE");
				session_start();
				
				// If session file is empty, clear and regenerate
				$currentSessionId = session_id();
				$activeFile = ($currentSessionId !== "")
					? rtrim($customSessionPath, "/\\").DIRECTORY_SEPARATOR."sess_".basename($currentSessionId)
					: "";

				// Clear old sessions (2%) (0 bytes)
				if(is_dir($customSessionPath) && random_int(1, 100) <= 2)
				  self::cleanExpiredSessions($customSessionPath, $maxLifetime);
         
			}

			if(empty($_SESSION["csrf_token"])) 
				$_SESSION["csrf_token"] = bin2hex(random_bytes(32));
        
		}

		public static function csrfToken(): string
		{
			return $_SESSION["csrf_token"] ?? "";
		}

		public static function verifyCsrf(?string $token): bool
		{
			return is_string($token) && hash_equals($_SESSION["csrf_token"] ?? "", $token);
		}

		public static function check(): bool
		{
			return isset($_SESSION["user"]) && is_array($_SESSION["user"]);
		}

		public static function user(): ?array
		{
			return $_SESSION["user"] ?? null;
		}

		public static function isAdmin(): bool
		{
			return self::check() && ($_SESSION["user"]["role"] ?? "") === "admin";
		}

		public static function loginUser(array $userRow): void
		{
    
			session_regenerate_id(true);
    
			$_SESSION["user"] = [
				"id" => (int)$userRow["id"],
				"username" => $userRow["username"],
				"email" => $userRow["email"],
				"role" => $userRow["role"]
			];
    
		}

		public static function logout(): void
		{
        
			$_SESSION = [];
        
			if(ini_get("session.use_cookies")) 
			{
            
				$params = session_get_cookie_params();
				setcookie(session_name(), "", time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
        
			}
        
			session_destroy();
    
		}

		private static function cleanExpiredSessions(string $dir, int $maxLifetime): void
		{
        
			$now = time();
			$currentId = session_id();

			foreach(glob($dir."/sess_*") ?: [] as $file) 
			{
			
				if(!is_file($file))
					continue;

				if($currentId !== "" && basename($file) === "sess_".$currentId)
					continue;
            
				$mtime = @filemtime($file);
				
				if($mtime !== false && ($now - $mtime) > $maxLifetime) 
          @unlink($file);
            
			}
    
		}
	
	}

?>