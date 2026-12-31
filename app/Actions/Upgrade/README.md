# Actions/Upgrade

Actualizador **autónomo** de neoSE: se ejecuta sin depender del sistema
(no carga `bootstrap.php`, ni temas, ni la sesión de la aplicación).

## Uso

### Web
```
https://tu-sitio.com/upgrade/index.php
```
(Muestra estado de versiones y, si la configuración guardada no sirve,
pide los datos de la base de datos: host, puerto, nombre, usuario, contraseña
y prefijo. Opcionalmente los guarda en `config/config.php`.)

### Consola
```bash
php app/Actions/Upgrade/index.php            # interactivo
php app/Actions/Upgrade/index.php --force    # re-verifica el esquema aunque esté al día
php app/Actions/Upgrade/index.php --save-config
# No interactivo:
php app/Actions/Upgrade/index.php --host=db.ejemplo.com --port=3306 --name=neose --user=neo --pass=secreto --prefix=nse_
```

## Qué hace
1. Compara la versión instalada (`config/installed.lock`) con la del código (`App\Core\Version`).
2. Conecta con la BD guardada o pide credenciales nuevas (**no asume localhost**).
3. Aplica el esquema canónico (`app/Actions/Database/Schema.php`), idempotente:
   `CREATE TABLE IF NOT EXISTS` — seguro de relanzar.
4. Avisa si la BD no tiene usuarios (falta administrador).
5. Actualiza el lock de versión.

## Seguridad
- Usa el actualizador siempre sobre HTTPS.
- Elimina o protege la carpeta `upgrade/` cuando no la necesites.

Ver también: `app/Actions/Migrate` (migraciones incrementales, futuro).
