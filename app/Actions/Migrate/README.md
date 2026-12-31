# Actions/Migrate

Reservado para el sistema de **migraciones** incrementales de neoSE.

- Cada migración será un archivo numerado (ej: `0001_add_plugins_table.php`)
  con sus sentencias `up`/`down`.
- El estado de migraciones aplicadas se registrará en una tabla
  (p. ej. `nse_migrations`).
- La fuente de verdad del esquema completo sigue siendo
  `app/Actions/Database/Schema.php`.

Aún no implementado (v0.3.0).
