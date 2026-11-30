# Plan unificado: migración de Bairespack a PHP 8.5

**Revisado: 30 de noviembre de 2026.** Este documento es la referencia única para planificar la migración. Describe el trabajo pendiente; **no significa que el código ya se haya migrado**. No se hicieron cambios de código al preparar este plan.

## Objetivo

Actualizar la aplicación desde Laravel 5.8/PHP 7.4 a una versión mantenida de Laravel y **PHP 8.5**. Al 30 de noviembre de 2026, PHP 8.6 ya fue publicado, pero Laravel 13 declara soporte para PHP 8.3–8.5; por eso PHP 8.5 es la versión más nueva dentro de la matriz oficial de Laravel 13. PHP 8.5.13 es el parche disponible de esa rama en la fecha de esta revisión. No recomendar PHP 8.6 hasta que Laravel y las dependencias elegidas declaren compatibilidad.

El destino propuesto es **Laravel 13 + PHP 8.5**. Laravel 13 requiere PHP 8.3 como mínimo y su matriz incluye PHP 8.5. PHP 8.3 es un mínimo compatible, **no una etapa obligatoria de migración**: no hace falta terminar primero un despliegue completo en 8.3 para luego repetirlo en 8.5. Durante los saltos de Laravel sí hay que usar, en cada etapa, una versión de PHP admitida por esa versión del framework; al alcanzar Laravel 13, probar y desplegar directamente en PHP 8.5.

PHP 8.5 tiene soporte activo previsto hasta el 31 de diciembre de 2027 y soporte de seguridad hasta el 31 de diciembre de 2029. Laravel 13 recibe correcciones de seguridad hasta el 17 de marzo de 2028. La compatibilidad final también depende de cada paquete de terceros: no se debe asumir que todas las librerías más recientes sean compatibles entre sí ni con PHP 8.5.

## Estado actual confirmado

| Componente | Estado actual |
|---|---|
| PHP local | El proyecto funciona en WAMP con PHP 7.4, según la comprobación del usuario. |
| Direcciones locales | `http://bairespack.test/` y `http://localhost/bairespack_laravel/public/`. |
| Laravel | `5.8.38`; `composer.json` limita PHP a `^7.1.3`. |
| Composer | El lock local contiene Laravel 5.8.38 y versiones antiguas/recientes mezcladas. El `composer.lock` de hosting es distinto; la migración debe partir de la copia local y su propio lock revisado. |
| Backend directo | Guzzle 7.9.2, Tinker 1.0.10, Laraveles Spanish 1.5.0, Localization 1.8.0, iSeed 2.6.4, Spatie Translatable 4.5.2 y Fideloper Proxy 4.4.2. |
| Desarrollo | PHPUnit 7.5.20, Faker `fzaninotto/faker` 1.9.2, Collision 3.2.0, Mockery 1.3.6, Whoops 2.16.0 y Laravel Dump Server 1.3.0. |
| Frontend | Laravel Mix 4, Webpack, Vue 2 y Bootstrap 4; los assets compilados están en `public/`. |
| Tests | Hay dos tests de ejemplo; no constituyen cobertura de regresión suficiente para una migración de este tamaño. |
| Hallazgo de compatibilidad | `AppServiceProvider` silencia globalmente `E_DEPRECATED` y `E_USER_DEPRECATED`; deberán corregirse las causas y retirarse ese filtro durante la migración. |
| Base/hosting | La base de datos y los archivos subidos son persistentes. El `.htaccess` del hosting selecciona PHP 7.4 y `public/index.php` contiene rutas específicas del hosting; actualizar ese entorno requiere una tarea de despliegue separada. |

En el código revisado no aparecieron usos directos de `Spatie\Translatable\HasTranslations`. Confirmar mediante búsqueda completa antes de decidir si el paquete se actualiza o se elimina. La localización de `mcamara/laravel-localization`, en cambio, sí está usada en rutas y vistas.

## Estrategia

No basta con cambiar la versión de PHP ni con sustituir `php` en `composer.json`. Laravel 5.8 no es compatible con el objetivo y el salto implica actualizar el framework, sus paquetes, configuración, tests, correo, autenticación, base de datos y build frontend.

Trabajar en una rama/copia separada, conservar WAMP/PHP 7.4 como entorno de referencia y avanzar por las guías oficiales de cada versión mayor: **5.8 -> 6 -> 7 -> 8 -> 9 -> 10 -> 11 -> 12 -> 13**. El upgrade guide actual de Laravel 13 cubre 12 -> 13, no el salto desde 5.8; cada etapa debe quedar instalable y verificable antes de continuar. Ajustar el runtime PHP de la rama de migración cuando lo requiera cada versión intermedia; no ejecutar Laravel 5.8 bajo PHP 8.5 esperando que una actualización de dependencias lo resuelva.

Antes de comprometerse con esa ruta, comparar el esfuerzo con crear un esqueleto Laravel 13 limpio y portar la aplicación por módulos. Registrar la decisión tras inventariar rutas, modelos, providers, middleware, vistas, tareas administrativas e integraciones. En ambos casos, preservar el esquema y los datos existentes.

## Plan de trabajo

### 1. Preparación y línea base

- Crear una rama/copia de migración y registrar el estado inicial de los archivos y dependencias.
- Mantener `bairespack_laravel` como referencia funcional en WAMP/PHP 7.4 durante la migración.
- Registrar versiones de PHP web y CLI, extensiones, Apache, Composer, MySQL/MariaDB, Node/npm y servicios del hosting. Preparar un entorno aislado con PHP 8.5 y el mismo motor/versión de base que se usará en staging.
- Respaldar base de datos, `public/uploads`, `storage/app`, `.env` productivo y `APP_KEY` de forma segura. Probar restauración; no usar credenciales ni datos productivos en pruebas.
- Hacer una matriz de flujos actuales: idiomas y rutas localizadas, inicio, contenido, búsqueda, administración, CRUD, autenticación, formularios, correo, captcha, imágenes y carga de archivos.

### 2. Cobertura de comportamiento

- Ampliar los dos tests de ejemplo con pruebas de rutas, formularios, validación, correo en modo falso, localización, login y operaciones CRUD esenciales.
- Preparar una base de datos de pruebas anonimizada. Probar migraciones tanto desde una base vacía como desde una copia representativa de datos existentes.
- Anotar resultados esperados antes de cambiar Laravel. No ejecutar `migrate:fresh` ni seeds sobre datos que se quieran conservar.

### 3. Framework y código de Laravel

Para cada salto de versión, seguir su upgrade guide oficial y revisar el diff de archivos del esqueleto. Resolver incompatibilidades antes de avanzar al siguiente mayor. Prestar atención a:

- `bootstrap/app.php`, `public/index.php`, `artisan`, `app/Http/Kernel.php`, middleware, providers, excepciones, rutas y archivos `config/*.php`.
- `fideloper/proxy`: retirarlo al llegar al cambio de Laravel 9 y migrar `TrustProxies` al middleware incluido en Laravel, conforme a la guía oficial.
- `MailController`: utiliza `Mail::failures()`, que debe revisarse al migrar desde SwiftMailer a Symfony Mailer; adaptar el manejo de errores de envío y probarlo con transporte de correo de prueba.
- Configuración de correo: revisar `MAIL_DRIVER` y las claves de `config/mail.php` para el formato del framework destino.
- `database/factories/UserFactory.php` usa la factor~iá antigua basada en `$factory`; adaptar factories y seeds al mecanismo de la versión destino.
- `AppServiceProvider`: quitar el silenciamiento general de deprecations una vez corregidas sus causas.
- `FrontendController` usa consultas JSON con `text->title_...` y `orWhere`; validar la sintaxis SQL, resultados y índices con los datos y motor reales.
- Mantener las rutas de localización funcionando. `mcamara/laravel-localization` genera rutas dinámicas y su documentación advierte que `route:cache` no funciona sin configuración adicional del paquete; no activar cache de rutas sin probar el mecanismo soportado.

### 4. Dependencias Composer

Cambiar constraints de `composer.json` y resolver el lockfile con Composer; **nunca editar `composer.lock` a mano** ni usar `--ignore-platform-reqs`. No fijar manualmente versiones internas de Symfony, Carbon, Monolog, Flysystem u otros componentes que el framework administra.

| Paquete actual | Acción para PHP 8.5 / Laravel 13 |
|---|---|
| `laravel/framework` 5.8.38 | Migrar por versiones mayores hasta `^13.0`; revisar cada guía y archivo del esqueleto. |
| `fideloper/proxy` 4.4.2 | Retirar al migrar a Laravel 9; usar `Illuminate\Http\Middleware\TrustProxies`. |
| `guzzlehttp/guzzle` 7.9.2 | Parece un candidato viable, pero confirmar la resolución Composer y el uso de su API con el stack final. |
| `laravel/tinker` 1.0.10 | Actualizar a una versión compatible; la guía Laravel 13 recomienda `^3.0`. |
| `mcamara/laravel-localization` 1.8.0 | Necesita una versión nueva: el proyecto upstream lista 2.0.x para Laravel 10 a 13 y PHP 8.2+. Probar middleware, traducción de URLs, formularios POST y cache de rutas. |
| `spatie/laravel-translatable` 4.5.2 | Confirmar si se usa. Si se conserva, escoger explícitamente una versión compatible con Laravel 13 y PHP 8.5. La release upstream 6.14.2 requiere PHP 8.4+ y admite Laravel 12/13, por lo que es candidata para este destino; resolver y probar su versión exacta con Composer. |
| `orangehill/iseed` 2.6.4 | Herramienta de desarrollo para generar seeds desde datos. Confirmar uso y actualizar a una release compatible; su proyecto upstream anuncia soporte Laravel 13/PHP 8+. No instalarla en producción si no hace falta. |
| `laraveles/spanish` 1.5.0 | Verificar la resolución con Laravel 13. Si solo se necesitan traducciones, valorar publicar/mantener los archivos `lang` en la aplicación en vez de depender de un paquete incompatible. |
| `fzaninotto/faker` 1.9.2 | Sustituir por `fakerphp/faker`; adaptar factories y datos generados. |
| `phpunit/phpunit` 7.5.20 | Actualizar al rango soportado por Laravel 13/PHP 8.5 (la guía actual indica PHPUnit 12); actualizar `phpunit.xml` y los tests. |
| `nunomaduro/collision`, `mockery/mockery`, `filp/whoops`, `beyondcode/laravel-dump-server` | Resolver versiones de desarrollo compatibles conjuntamente. Retirar dump-server/Whoops si no aportan uso necesario. |

La resolución final debe probarse desde cero con `composer install` y `composer check-platform-reqs` bajo PHP 8.5. No copiar el lock de `bairespack_hosting`: sus versiones difieren del lock local. Registrar por qué se actualiza, reemplaza o elimina cada dependencia.

### 5. Frontend y recursos

Laravel Mix 4/Webpack, Vue 2, Sass y Bootstrap 4 no son un requisito directo para ejecutar PHP 8.5, pero la cadena es antigua. Primero conservar el build actual y demostrar que compila los assets existentes con versiones Node/npm documentadas. Luego decidir como trabajo separado si conviene migrar Mix a Vite y Vue 2 a una versión mantenida; comprobar galería, drag-and-drop, multiselect, layout y comportamiento en navegadores. No cambiar simultáneamente backend y frontend sin una matriz de regresión.

### 6. Base de datos, archivos y despliegue

- Probar migraciones y seeds en copias; revisar claves, columnas JSON, charset/collation, nombres sensibles a mayúsculas y duración de consultas.
- No versionar ni desplegar `.env` local. Preservar la `APP_KEY` productiva y las rutas actuales de archivos persistentes.
- El hosting actualmente tiene PHP 7.4 en su handler cPanel, mientras que el objetivo es PHP 8.5. Antes de publicar, confirmar que el proveedor ofrece PHP 8.5 para **Apache/web y CLI**, extensiones requeridas, MySQL compatible y Composer; actualizar `public/.htaccess`/PHP handler y `public/index.php` según la estructura real, sin copiar las rutas locales a ciegas.
- Mantener una guía de despliegue con `.env`, `public/index.php`, `.htaccess`, `storage`, uploads y cachés como archivos/ajustes de entorno. Los manifiestos `bootstrap/cache/packages.php` y `services.php` se generan durante el descubrimiento de paquetes y no se editan manualmente.

## Criterios de aceptación

- [ ] `composer install` reproduce el lock final en PHP 8.5 sin ignorar requisitos; `composer check-platform-reqs` pasa en CLI y servidor web.
- [ ] Todos los paquetes directos tienen compatibilidad verificada para Laravel 13 y PHP 8.5, o fueron sustituidos/eliminados con decisión documentada.
- [ ] El sistema de tests actualizado y la matriz manual cubren flujos públicos y administrativos; no quedan deprecations ocultas por el código.
- [ ] Migraciones probadas desde cero y sobre una copia de los datos; respaldo y restauración verificados.
- [ ] Se verifican correo, captcha, rutas localizadas, URLs POST, autenticación, archivos, búsqueda JSON, build frontend y permisos.
- [ ] Staging corre PHP 8.5 con extensiones equivalentes a producción y existe procedimiento de rollback de código, runtime, base de datos y archivos.
- [ ] Se conserva esta migración como el plan canónico; la publicación no empieza hasta completar y aprobar estas verificaciones.

## Fuentes oficiales revisadas el 30/11/2026

- [Laravel 13: requisitos de servidor](https://laravel.com/docs/13.x/deployment#server-requirements) y [política de soporte / matriz PHP](https://laravel.com/docs/13.x/releases): PHP 8.3–8.5; Laravel 13 tiene seguridad hasta 17/03/2028.
- [Guía de actualización Laravel 13](https://laravel.com/docs/13.x/upgrade) y [guías de migración anteriores](https://laravel.com/docs/upgrade): la guía de 13 parte desde Laravel 12.
- [Versiones PHP soportadas](https://www.php.net/supported-versions.php) y [guía de migración PHP 8.5](https://www.php.net/migration85/): PHP 8.5 tiene seguridad prevista hasta 31/12/2029. PHP 8.6 ya fue publicado, pero está fuera de la matriz de Laravel 13.
- [Laravel 9: TrustProxies](https://laravel.com/docs/9.x/upgrade#trusted-proxies).
- [mcamara/laravel-localization: matriz de compatibilidad y route cache](https://github.com/mcamara/laravel-localization).
- [spatie/laravel-translatable: releases](https://github.com/spatie/laravel-translatable/releases): release 6.14.2 requiere PHP 8.4+.
- [orangehill/iseed](https://github.com/orangehill/iseed): compatibilidad anunciada con Laravel 13/PHP 8+.
