<?php
	
	/*
    neoSE is a complete rewrite of SePortal, recreating its functionality.
    Original file name: Database.php
		Copyright (C) 2026 neoSE & contributors.
    Licensed under GPL-3.0, see the license file on the root project structure for more information.

	*/

	declare(strict_types=1);
	namespace Core;

	use mysqli;
	use mysqli_result;
	use RuntimeException;

	class Database
	{
    
		private static ?mysqli $connection = null;
		private static string $prefix = "";

		/*
			Purpose: connect to databse
		*/
		public static function connect(array $config, string $prefix = ""): mysqli
		{
			
			// We sanitize the prefix for security (only letters, numbers, and underscores)
			self::$prefix = (string)preg_replace('/[^a-zA-Z0-9_]/', "", $prefix);

			if(self::$connection === null) 
			{
				
				mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
				self::$connection = new mysqli(
					$config["host"],
					$config["user"],
					$config["pass"],
					$config["name"],
					(int)$config["port"]
				);
				self::$connection->set_charset($config["charset"]);
        
			}
        
			return self::$connection;
    
		}

		/*
			Purpose: return instance
		*/
		public static function getInstance(): mysqli
		{
			
			if(self::$connection === null)
				throw new RuntimeException("The connection to the database has not been initialized.");
       
			return self::$connection;
			
		}

		/*
			Purpose: return table prefix
		*/
		public static function table(string $name): string
		{
			return self::$prefix . $name;
		}
		
		/*
			Purpose: replace {table} with prefix + table in any SQL query.
		*/
		private static function applyPrefix(string $sql): string
		{
      
			return (string)preg_replace_callback('/\{([a-zA-Z0-9_]+)\}/', function (array $matches): string {
				return self::$prefix . $matches[1];
			}, $sql);
			
		}
		
		/*
			Purpose: executes any query using secure prepared statements.
		*/
		public static function query(string $sql, string $types = "", array $params = []): mysqli_result|bool
		{
        
			$db = self::getInstance();
			$sql = self::applyPrefix($sql);
			$stmt = $db->prepare($sql);
			
			if($types !== "" && !empty($params)) 
				$stmt->bind_param($types, ...$params);
			
			$stmt->execute();
			$result = $stmt->get_result();
        
			if($result === false) 
			{
				
				$stmt->close();
				return true;
        
			}
        
			return $result;
    
		}

		/*
			Purpose: return array from sql query
		*/
		public static function fetchAll(string $sql, string $types = '', array $params = []): array
		{
    
			$res = self::query($sql, $types, $params);
			if(!$res instanceof mysqli_result) return [];
			$rows = $res->fetch_all(MYSQLI_ASSOC);
			$res->free();
			
			return $rows;

		}

		/*
			Purpose: return unique array from sql query
		*/
		public static function fetchOne(string $sql, string $types = '', array $params = []): ?array
		{
    
			$res = self::query($sql, $types, $params);
   
			if($res instanceof mysqli_result) 
			{
        
				$row = $res->fetch_assoc();
				$res->free();
				return $row ?: null;
    
			}
    
			return null;

		}

		/*
			Purpose: return las insert id
		*/
		public static function lastInsertId(): int
		{
			return (int)self::getInstance()->insert_id;
		}

	}

?>