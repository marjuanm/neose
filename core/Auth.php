<?php

	/*
    neoSE is a complete rewrite of SePortal, recreating its functionality.
    Original file name: Auth.php
		Copyright (C) 2026 neoSE & contributors.
    Licensed under GPL-3.0, see the license file on the root project structure for more information.

	*/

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
				ini_set("session.use_only_cookies", "1");
				ini_set("session.use_strict_mode", "1");
				
				$isHttps = (isset($_SERVER["HTTPS"]) && strtolower((string)$_SERVER["HTTPS"]) === "on")
					|| (strtolower((string)($_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "")) === "https");
					
				session_set_cookie_params([
					"lifetime" => $maxLifetime,
					"path" => "/",
					"httponly" => true,
					"samesite" => "Lax",
					"secure" => $isHttps,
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

			// Validate user agent integrity
			if(!self::validateUserAgent())
			{
				self::logout();
				session_start();
			}

			if(empty($_SESSION["csrf_token"])) 
				$_SESSION["csrf_token"] = bin2hex(random_bytes(32));
        
		}

		/*
			Purpose: return current csr token
		*/
		public static function csrfToken(): string
		{
			return $_SESSION["csrf_token"] ?? "";
		}

		/*
			Purpose: check csr token
		*/
		public static function verifyCsrf(?string $token): bool
		{
			return is_string($token) && hash_equals($_SESSION["csrf_token"] ?? "", $token);
		}

		/*
			Purpose: check if the session is active
		*/
		public static function check(): bool
		{
			return isset($_SESSION["user"]) && is_array($_SESSION["user"]) && self::validateUserAgent();
		}

		/*
			Purpose: return current user
		*/
		public static function user(): ?array
		{
			return self::check() ? $_SESSION["user"] : null;
		}

		/*
			Purpose: return isAdmin flag
		*/
		public static function isAdmin(): bool
		{
			return self::check() && ($_SESSION["user"]["role"] ?? "") === "admin";
		}

		/*
			Purpose: login user action
		*/
		public static function loginUser(array $userRow): void
		{
    
			session_regenerate_id(true);
			$_SESSION["csrf_token"] = bin2hex(random_bytes(32));
			$_SESSION["ua_hash"] = self::currentUaHash();
    
			$_SESSION["user"] = [
				"id" => (int)$userRow["id"],
				"username" => $userRow["username"],
				"email" => $userRow["email"],
				"role" => $userRow["role"]
			];
    
		}

		/*
			Purpose: log out action
		*/
		public static function logout(): void
		{
        
			$_SESSION = [];
        
			if(ini_get("session.use_cookies")) 
			{
            
				$params = session_get_cookie_params();
				setcookie(session_name(), "", [
					"expires"  => time() - 42000,
					"path"     => $params["path"] ?: "/",
					"domain"   => $params["domain"] ?: "",
					"secure"   => (bool)$params["secure"],
					"httponly" => (bool)$params["httponly"],
					"samesite" => $params["samesite"] ?: "Lax",
				]);
        
			}
        
			session_destroy();
    
		}

		/*
			Purpose: return user agent hash
		*/
		private static function currentUaHash(): string
		{
			return hash("sha256", (string)($_SERVER["HTTP_USER_AGENT"] ?? ""));
		}

		/*
			Purpose: validate user agent
		*/
		private static function validateUserAgent(): bool
		{
			
			if(empty($_SESSION["ua_hash"]) || !is_string($_SESSION["ua_hash"]))
				return true;

			return hash_equals($_SESSION["ua_hash"], self::currentUaHash());
		
		}

		/*
			Purpose: clear old sessions
		*/
		private static function cleanExpiredSessions(string $dir, int $maxLifetime): void
		{

			if(!is_dir($dir))
				return;

			$now = time();
			$currentId = session_id();
			$baseDir = rtrim($dir, "/\\");

			foreach(glob($baseDir."/sess_*") ?: [] as $file)
			{

				if(!is_file($file))
					continue;

				if($currentId !== "" && basename($file) === "sess_".$currentId)
					continue;

				$mtime = @filemtime($file);

				if($mtime !== false && ($now - $mtime) > $maxLifetime)
				{

					$fp = @fopen($file, "c+");

					if($fp !== false)
					{

						if(@flock($fp, LOCK_EX | LOCK_NB))
						{

							@flock($fp, LOCK_UN);
							@fclose($fp);
							@unlink($file);

						}
						else
						  @fclose($fp);

					}

				}

			}

		}
	
	}

?>