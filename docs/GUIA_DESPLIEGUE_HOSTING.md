# Guía de archivos para subir al hosting

Esta guía asume que `bairespack_laravel` es la copia local de trabajo y `bairespack_hosting` era una copia local del sitio web. La carpeta local `bairespack_hosting` no es el servidor en vivo.

## Archivos a excluir o conservar en el servidor

| Archivo o carpeta | Acción al desplegar | Motivo |
|---|---|---|
| `.env` | **Excluir. Conservar el del servidor.** | Contiene credenciales y configuración propia del entorno web. No reemplazarlo por el archivo local. |
| `public/index.php` | **No excluir. Conservar el del hosting o adaptar sus rutas antes de reemplazarlo.** | Es el punto de entrada de Laravel. El local carga `../vendor` y `../bootstrap`; el del hosting carga `../bairespack_laravel/vendor` y `../bairespack_laravel/bootstrap`. |
| `public/.htaccess` | **Conservar el del hosting; combinar manualmente cambios necesarios.** | Incluye las reglas de Laravel y el manejador cPanel `ea-php74`. No sobrescribirlo con el archivo local sin revisar el PHP y la configuración del servidor. |
| `bootstrap/cache/*.php` generado por Laravel | **Excluir del paquete de subida.** | Incluye manifiestos como `packages.php` y `services.php`, que se regeneran al instalar/autodescubrir paquetes. No editarlos ni copiarlos desde la máquina local. |
| `composer.json` y `composer.lock` | **Subir juntos cuando cambien las dependencias. No excluir.** | Declaran los paquetes y fijan sus versiones exactas. En el servidor ejecutar `composer install`; evitar `composer update` en producción. Revisar antes que las dependencias sean compatibles con el PHP configurado en el hosting. |
| `vendor/` | **Excluir si Composer se ejecutará en el hosting.** | El servidor crea esta carpeta desde `composer.lock`. Si el hosting no permite ejecutar Composer, el paquete de despliegue debe incluir `vendor` generado desde ese mismo lock y compatible con el PHP del hosting. |
| `storage/framework/` | **Excluir de la sincronización destructiva y conservar en el servidor.** | Contiene cachés, vistas compiladas y sesiones. Sobrescribir o borrar sesiones cierra sesiones activas; las cachés pueden requerir regeneración. |
| `storage/logs/` | **Excluir de la subida y conservar según la política de logs.** | Son registros de ejecución útiles para diagnosticar el sitio, no código fuente. |
| `storage/app/` y `public/uploads/` | **No reemplazar en bloque. Conservar y subir archivos solo cuando corresponda.** | Pueden contener archivos cargados por usuarios o administradores. Una sincronización con borrado podría eliminar contenido del sitio. |
| `node_modules/` | **Excluir.** | Dependencias de compilación local; no hacen falta en el servidor si se suben los assets compilados. |
| `public/js/app.js` y `public/css/app.css` | **Subir si cambian los recursos frontend.** | Este proyecto los genera con Laravel Mix. Compilar localmente con `npm run prod` y subir los resultados generados. |
| `public/robots.txt` | **Conservar la versión existente del hosting salvo que se decida cambiarla.** | Está en la copia de hosting y no en la local; puede contener reglas de indexación específicas del sitio. |

## Procedimiento sugerido

1. Crear una copia de seguridad del sitio antes del despliegue.
2. Subir los cambios de la aplicación sin reemplazar `.env`, `public/index.php`, `public/.htaccess`, datos de `storage` ni archivos cargados en `public/uploads`.
3. Si se modificaron dependencias, subir `composer.json` y `composer.lock` juntos y ejecutar `composer install` con la versión de PHP configurada para el hosting.
4. Dejar que los scripts de Composer regeneren el descubrimiento de paquetes. Si la instalación se ejecuta sin scripts, ejecutar `php artisan package:discover` usando el PHP del hosting.
5. Si se modificó JavaScript o Sass, ejecutar `npm run prod` localmente y subir `public/js/app.js` y `public/css/app.css`.
6. Verificar el sitio y sus formularios después del despliegue.

## Sobre `bairespack_hosting`

Puedes eliminar manualmente la copia local `bairespack_hosting` cuando ya no necesites consultarla. Esa eliminación local no borra el sitio en vivo. Conserva esta guía porque registra las diferencias de despliegue importantes: las rutas de `public/index.php`, el manejador PHP de `.htaccess` y el `robots.txt` del hosting.
