<?php

	/*
    neoSE is a complete rewrite of SePortal, recreating its functionality.
    Original file name: login.php
		Copyright (C) 2026 neoSE & contributors.
    Licensed under GPL-3.0, see the license file on the root project structure for more information.

	*/
	
	declare(strict_types=1);
	namespace Core;

	class Lang
	{
    
    private static bool $localeLoaded = false;
    private static array $catalogs = [];
		private static array $scopes = [
        'core' => [
            'type' => 'core',
            'slug' => '',
            'dir'  => __DIR__ . '/../lang',
        ],
    ];

    public static function registerScope(string $scope, string $dir, string $type = 'core', string $slug = ''): void
    {
        $real = realpath($dir);
        if ($real !== false && is_dir($real)) {
            self::$scopes[$scope] = [
                'type' => $type,
                'slug' => self::sanitizeSlug($slug),
                'dir'  => $real,
            ];
        }
    }

    public static function getTranslation(string $str, string $scope = 'core', string $slug = ''): string
    {
        
				$locale = "es_MX";
        $catalog = self::loadCatalog($scope, $slug, $locale);

        if (isset($catalog[$str]) && $catalog[$str] !== '') {
            return $catalog[$str];
        }

        // Fallback automático a neoSE/lang (core)
        if ($scope !== 'core') {
            $coreCatalog = self::loadCatalog('core', '', $locale);
            if (isset($coreCatalog[$str]) && $coreCatalog[$str] !== '') {
                return $coreCatalog[$str];
            }
        }

        return $str;
    }

    private static function resolveDir(string $scope, string $slug): ?string
    {
        $cleanScope = strtolower(trim($scope));
        $cleanSlug  = self::sanitizeSlug($slug);

        // Si ya se registró explícitamente (por ejemplo 'theme:community' o 'plugin:blog')
        $key = $cleanSlug !== '' ? "{$cleanScope}:{$cleanSlug}" : $cleanScope;
        if (isset(self::$scopes[$key])) {
            return self::$scopes[$key]['dir'];
        }

        return match ($cleanScope) {
            'theme'  => $cleanSlug !== '' ? self::realSubdir(__DIR__ . '/../content/themes/' . $cleanSlug . '/lang') : null,
            'plugin' => $cleanSlug !== '' ? self::realSubdir(__DIR__ . '/../content/plugins/' . $cleanSlug . '/lang') : null,
            default  => self::realSubdir(__DIR__ . '/../lang'),
        };
    }

    private static function realSubdir(string $path): ?string
    {
        $real = realpath($path);
        return ($real !== false && is_dir($real)) ? $real : null;
    }

    private static function sanitizeSlug(string $value): string
    {
        $clean = strtolower(trim($value));
        return preg_match('/^[a-z0-9_-]{1,64}$/', $clean) ? $clean : '';
    }

    private static function loadCatalog(string $scope, string $slug, string $locale): array
    {
        $cleanScope = strtolower(trim($scope));
        $cleanSlug  = strtolower(trim($slug));
        $cleanSlug  = preg_match('/^[a-z0-9_-]{1,64}$/', $cleanSlug) === 1 ? $cleanSlug : '';
        $cleanLocale = preg_replace('/[^a-zA-Z0-9_-]/', '', trim($locale)) ?? '';

        if ($cleanLocale === '') {
            return [];
        }

        $cacheKey = "{$cleanScope}:{$cleanSlug}|{$cleanLocale}";
        if (isset(self::$catalogs[$cacheKey])) {
            return self::$catalogs[$cacheKey];
        }

        $dir = self::resolveDir($cleanScope, $cleanSlug);
        if ($dir === null) {
            return self::$catalogs[$cacheKey] = [];
        }

        $file = realpath($dir . DIRECTORY_SEPARATOR . $cleanLocale . '.php');
				
				if (
            !is_file($file)
						
        ) {
            return self::$catalogs[$cacheKey] = [];
        }
				
        /*if (
            $file === false ||
            !str_starts_with($file, $dir . DIRECTORY_SEPARATOR) ||
            !is_file($file)
        ) {echo "fallo";
            return self::$catalogs[$cacheKey] = [];
        }*/

        $data = require $file;
        if (!is_array($data)) {
            error_log("neoSE Lang invalid catalog format: {$file}");
            return self::$catalogs[$cacheKey] = [];
        }

        $catalog = [];
        foreach ($data as $source => $translated) {
            if (is_string($source) && is_string($translated)) {
                $catalog[$source] = $translated;
            }
        }

        return self::$catalogs[$cacheKey] = $catalog;
    }


	}

?>