<?php

  /*
    neoSE is a complete rewrite of SePortal, recreating its functionality.
    Original file name: config.php
		Copyright (C) 2026 neoSE & contributors.
    Licensed under GPL-3.0, see the license file on the root project structure for more information.

	*/


	declare(strict_types=1);

	return [
    'app_name' => 'neoSE',
		'tables_prefix' => '',
    'base_url' => '', // Empty autodetection or set '/neoSE'
    'db' => [
        'host' => '127.0.0.1', // Or localhost
        'port' => 3306,
        'name' => '',
        'user' => '',
        'pass' => '',
        'charset' => 'utf8mb4'
    ],
    'uploads' => [
        'max_download_size' => 20 * 1024 * 1024, // 20 MB
        'max_image_size'    => 5 * 1024 * 1024,  // 5 MB
        'allowed_downloads' => ['zip', 'pdf', 'txt', 'rar', '7z', 'doc', 'docx', 'xls', 'xlsx'],
        'allowed_images'    => ['image/jpeg', 'image/png', 'image/webp']
    ]
	];
	
?>
