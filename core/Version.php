<?php

	/*
    neoSE is a complete rewrite of SePortal, recreating its functionality.
    Original file name: Version.php
		Copyright (C) 2026 neoSE & contributors.
    Licensed under GPL-3.0, see the license file on the root project structure for more information.

	*/

	declare(strict_types=1);
	namespace Core;

	class Version
	{
		
		private static $lastversion = "0.2.4";
	
	  /* 
			Purpose: return last neoSE version 
		*/
		public static function getLastVersion(): string
		{
			return self::$lastversion ?? "0.1.0";
		}
		
	}
	
?>