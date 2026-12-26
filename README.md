# What is neoSE?
**neoSE** is a project inspired by the legacy CMS [**SePortal**](https://web.archive.org/web/20180814144328/http://www.seportal.org/), but written from scratch. Although the original source code was consulted as a reference, the entire system has been redeveloped for several reasons:

- **Security flaws:** Like many CMS platforms from the early 2000s, SePortal proved to be insecure despite its popularity; many such systems were never patched or were left partially abandoned.
- **Compatibility with modern PHP:** These systems were written for PHP 4 or 5—as was the case with SePortal—and cann't run on PHP 8+, which are essential for maintaining security and current support.
- **Non-responsive design:** SePortal does not adapt well to mobile screens, a fundamental requirement for today’s web.

This is why **neoSE** was created: it aims to evoke the legacy of early PHP-based systems through a fresh, modern approach. It does not reuse any code from the original; instead, it rebuilds the concept from the ground up, seeking to revive the spirit of the CMS platforms from the turn of the century.

neoSE is still in a preliminary design phase; features will be added gradually, with the goal of recreating the legendary CMS that served as its inspiration.

If you would like to see a demo of its development, please click on [this link](https://www.busquedaweb.com/demosweb/neose).

# 🚀 Updates for the latest version (0.4.0):

**Friendly URLs + standalone updater:**

- **Friendly URLs:** no more `index.php?r=...`. Each route declares its URL pattern in `routes.php` (e.g. `/article/{slug}`, `/downloads`, `/admin/articles`) and the new `App\Core\Url` class generates/resolves them honoring `base_url`. The legacy `?r=` format still works as an internal fallback (servers without `mod_rewrite`), but the UI never generates it.
- **Standalone updater** (`/upgrade/index.php` or `php app/Actions/Upgrade/index.php`): runs **without depending on the system** (no bootstrap, themes or session). Compares installed vs code version and, as a verification step, **always asks for the database data** (host, port, name, user, password, prefix; it does not assume localhost) — the saved config is only used for the status panel and form pre-fill (never the password). Applies the canonical schema idempotently and updates the version lock. Options: `--force`, `--save-config`, `--host=… --name=…` (non-interactive CLI; the CLI reuses the saved config when it works).
- **Development server:** `php -S localhost:8000 router.php` (the included `router.php` mimics the `.htaccess` routing).

Previous release (0.3.0) — **complete restructuring** based on the project guidelines (`Informacion.txt`), applying SOLID, KISS and DRY principles:

- **New architecture:** `app/` (Core, Controllers, Models, Actions), `views/` (auth, site, dashboard, themes) and a thin `index.php` front controller with `autoload.php`, `bootstrap.php`, `routes.php` and a dedicated `Router`.
- **MySQLi → PDO** with named placeholders and exception-based error handling.
- **Web installer** at `/install/index.php`: requirements check, database creation, canonical schema (`app/Actions/Database/Schema.php`), initial admin, seed data and automatic `config/config.php` generation. Every boot checks the installation state and redirects to the installer when needed.
- **All missing routes registered** (comments AJAX, article deletion, uploads, file serving) and critical bugs fixed (corrupted comments SQL, wrong upload paths, theme/view resolution, 404 status).
- **Security hardening:** reinforced CSRF, robust HTML sanitizing, current-password requirement on password changes, POST+CSRF deletions, sessions outside the webroot, denied HTTP access to `app/` and `config/`, protected downloads and active security headers.

See [CHANGELOG](CHANGELOG) for the full version history.

# 🗂 Project structure

```
/raiz
├── app/                      ← Núcleo + lógica (protegido del acceso web)
│   ├── Core/                 ← Router, Database (PDO), Auth, Helpers, Theme, View, Menubar, Version
│   ├── Controllers/          ← Home, Auth, Article, Admin, Download, Gallery
│   ├── Models/               ← User, Article, Comment, Category, Download, GalleryItem, Menu
│   └── Actions/
│       ├── Install/          ← Instalador (código real de /install/)
│       ├── Upgrade/          ← Actualizaciones (futuro)
│       ├── Database/         ← Esquema canónico (Schema.php)
│       └── Migrate/          ← Migraciones (futuro)
├── views/                    ← Vistas (PHP nunca ejecutable por URL)
│   ├── auth/                 ← login, register, profile
│   ├── site/                 ← article, downloads, gallery
│   ├── dashboard/            ← admin_articles
│   ├── errors/               ← 404 de respaldo
│   └── themes/               ← default/ y community/ (layout, home, 404, style.css)
├── install/                  ← Punto de entrada web del instalador
├── upgrade/                  ← Punto de entrada web del actualizador autónomo
├── assets/                   ← iconos, imágenes, JS
├── config/                   ← config.php + installed.lock (protegido)
├── content/                  ← plugins/ y uploads/
├── tests/                    ← Pruebas (humo sin BD y verificación UTF-8)
├── autoload.php              ← Autoload PSR-4 (App\ → app/)
├── bootstrap.php             ← Arranque: instalación, config, tema, sesión, BD
├── routes.php                ← Registro de rutas (con su URL amigable)
├── router.php                ← Enrutador para `php -S` (desarrollo)
└── index.php                 ← Front controller
```

# 🔗 URLs

| URL | Ruta |
|---|---|
| `/` o `/home` | Portada |
| `/article/{slug}` | Artículo |
| `/downloads` · `/downloads/upload` · `/download/{id}` | Descargas |
| `/gallery` · `/gallery/upload` | Galería |
| `/login` · `/register` · `/logout` · `/profile` | Autenticación |
| `/admin/articles` · `/admin/articles/delete` | Administración |
| `/comment` | Comentarios (AJAX POST) |

**Requisitos:** `mod_rewrite` de Apache (el `.htaccess` incluido hace todo el trabajo).
En subcarpeta (ej: `/neoSE`), descomenta y ajusta `RewriteBase /neoSE/` en el `.htaccess`
y pon `'base_url' => '/neoSE'` en `config/config.php`.

**nginx** (equivalente):
```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

**Desarrollo local:** `php -S localhost:8000 router.php`

# ⚙️ Requirements & installation

- **PHP 8.0 – 8.6** (verified on 8.4.29, 8.5.14 and 8.6.1 — full end-to-end testing on 8.6; zero deprecations/warnings under `E_ALL` on all three) with `pdo_mysql`, `mbstring`, `iconv`, `fileinfo` and optionally `gd` (gallery thumbnails).
- **MySQL/MariaDB** with InnoDB.
- Apache with `mod_headers` (recommended) — the included `.htaccess` files apply security hardening.

**Installation:**

1. Upload the files to your web server.
2. Browse to `https://your-site.com/install/index.php`.
3. The installer checks requirements, creates the database and tables (prefix `nse_` by default), the admin user and writes `config/config.php`.
4. Done — the installer locks itself via `config/installed.lock`; delete the `install/` folder if you prefer.

> The web installer is the only supported installation path: it creates the database,
> the tables (canonical schema in `app/Actions/Database/Schema.php`), the admin user,
> the seed data and `config/config.php`. The old manual `database.sql` import was
> removed in v0.4.0 — you can recover it from the git history if ever needed.

**Updating (upgrades):** after replacing the files with a new version, run the standalone
updater at `/upgrade/index.php` (web) or `php app/Actions/Upgrade/index.php` (console).
It works even if the system is broken: as a verification step it always asks for the
database data (host, port, name, user, password, prefix — never assuming localhost);
the saved configuration is only used for the status panel and form pre-fill.
Delete or protect the `upgrade/` folder when you no longer need it.

# 📋 License:
neoSE is distributed under the GPL-3 license but is provided "as is." Use it at your own risk; the author is not liable for data loss, file corruption, loss of profits, or any other consequences resulting from the use of this software.

The software will be updated periodically to fix any errors that may arise during its development. We recommend downloading and updating to the latest version to minimize the risk of data loss and maintain system security. Always keep backups of your important data.
