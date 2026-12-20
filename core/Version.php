<?php

	declare(strict_types=1);
	namespace Core;

	class Version
	{
		
		private static $lastversion = "0.2.3";
	
	  /* 
			Purpose: return last neoSE version 
		*/
		public static function getLastVersion(): string
		{
			return self::$lastversion ?? "0.1.0";
		}
		
	}
	
?>