# Levantar Bairespack en WAMP (Windows)

Esta guía describe cómo ejecutar localmente el proyecto actual con **PHP 7.4**. El proyecto fue comprobado en WAMP con ambas direcciones:

- `http://bairespack.test/`
- `http://localhost/bairespack_laravel/public/`

La aplicación está en `C:\wamp64\www\bairespack_laravel` y su directorio público es `public/`.

## 1. Seleccionar PHP 7.4 en WAMP

En el menú de Wampserver selecciona PHP 7.4 y reinicia todos los servicios. Asegúrate de que la terminal use también PHP 7.4; el PATH puede apuntar a otra versión aunque Apache ya esté usando 7.4.

```powershell
php -v
php -m
where.exe php
composer --version
```

Si la terminal no muestra PHP 7.4, agrega al PATH la carpeta PHP 7.4 de WAMP (por ejemplo `C:\wamp64\bin\php\php7.4.33`) y abre una terminal nueva. Apache y Composer deben usar versiones compatibles.

Activa como mínimo las extensiones `openssl`, `pdo_mysql`, `mbstring`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath` y `fileinfo`. Reinicia los servicios después de cambiar extensiones.

## 2. Apache y direcciones locales

El directorio público de Laravel es `C:/wamp64/www/bairespack_laravel/public`. No configures como raíz web la carpeta superior del proyecto.

### Dirección `http://bairespack.test/`

El VirtualHost de WAMP debe apuntar a `public/`. Una configuración equivalente es:

```apache
<VirtualHost *:80>
    ServerName bairespack.test
    DocumentRoot "C:/wamp64/www/bairespack_laravel/public"
    <Directory "C:/wamp64/www/bairespack_laravel/public">
        AllowOverride All
        Require local
    </Directory>
</VirtualHost>
```

En `C:\Windows\System32\drivers\etc\hosts` debe existir:

```text
127.0.0.1 bairespack.test
```

Habilita `rewrite_module` en WAMP y permite `AllowOverride All` para que Apache aplique `public/.htaccess`. Reinicia los servicios tras cambiar Apache o el VirtualHost.

### Dirección `http://localhost/bairespack_laravel/public/`

Esta dirección usa el VirtualHost predeterminado de WAMP y no requiere el alias `bairespack.test`. Mantén habilitado `rewrite_module`; `public/.htaccess` se ocupa de enviar las rutas de Laravel a `index.php`.

En `.env`, configura `APP_URL` con la dirección que uses como principal, por ejemplo `http://bairespack.test`. Si usas la otra dirección para probar, puedes abrirla directamente en el navegador.

## 3. Instalar dependencias y configurar `.env`

Abre PowerShell en `C:\wamp64\www\bairespack_laravel` y ejecuta:

```powershell
composer install
```

Composer instala las versiones fijadas en `composer.lock`. No ejecutes `composer update` como parte del arranque.

El checkout local ya tiene `.env`. Conserva una copia antes de editarlo y configura allí la conexión a MySQL local. Si preparas una copia limpia y `.env` no existe, crea el archivo desde el ejemplo:

```powershell
Copy-Item .env.example .env
```

Luego genera una clave para esa instalación local:

```powershell
php artisan key:generate
```

Usa valores locales semejantes a estos, cambiando la base, el usuario y la contraseña según tu WAMP:

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://bairespack.test
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=bairespack_local
DB_USERNAME=root
DB_PASSWORD=
```

`root` sin contraseña es habitual en una instalación local, pero depende de tu configuración. No copies credenciales de otro entorno. Si cambias `.env`, limpia la configuración almacenada:

```powershell
php artisan config:clear
```

## 4. Crear o importar la base de datos

Inicia MySQL desde WAMP. En phpMyAdmin, crea una base vacía con el mismo nombre indicado en `DB_DATABASE` (por ejemplo `bairespack_local`) y usa `utf8mb4` si la interfaz lo solicita. Verifica que el usuario indicado en `.env` tenga permisos sobre esa base.

El proyecto contiene migraciones y seeds, pero no incluye un respaldo SQL de los datos del sitio. Si necesitas datos reales, pide el respaldo correspondiente e impórtalo en una base local separada. No ejecutes `migrate:fresh` en una base cuyos datos quieras conservar.

Para crear las tablas en una base local vacía:

```powershell
php artisan migrate
```

Opcionalmente, carga los datos de ejemplo incluidos:

```powershell
php artisan db:seed
```

Los seeds no son necesarios para iniciar la aplicación y pueden borrar o reinsertar registros en algunas tablas. Ejecútalos solamente en una base local descartable; no sobre datos que quieras preservar.

## 5. Abrir la aplicación y assets

Con Apache y MySQL activos, abre cualquiera de estas direcciones:

- `http://bairespack.test/`
- `http://localhost/bairespack_laravel/public/`

Los assets compilados ya están en `public/js` y `public/css`; no hace falta instalar Node para el primer arranque. Si modificas `resources/js` o `resources/sass`, instala las dependencias de Node y compila:

```powershell
npm install
npm run prod
```

## Problemas frecuentes

- **Composer indica incompatibilidad de PHP:** selecciona PHP 7.4 en WAMP y revisa que `php -v` y Composer usen esa versión.
- **Error de conexión a MySQL:** verifica que MySQL esté iniciado, el puerto, el nombre de base y las credenciales en `.env`; luego ejecuta `php artisan config:clear`.
- **404 en rutas internas:** habilita `rewrite_module`, comprueba `AllowOverride All` y que el VirtualHost use `public` como `DocumentRoot`.
- **Error de escritura:** confirma que Windows permita escribir en `storage/` y `bootstrap/cache/`.
- **Error sin detalle:** en desarrollo comprueba `APP_DEBUG=true` y revisa `storage/logs/laravel.log`. No dejes el debug activado en un sitio expuesto.
- **Faltan fotos o contenido:** los archivos locales de `public/uploads` no incluyen necesariamente todos los datos reales del servidor; impórtalos desde el respaldo adecuado si los necesitas.
