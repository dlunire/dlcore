# Settings — Configuración tipada de la aplicación

## Descripción

`Settings` es un **value object inmutable** que representa la configuración completa de la aplicación, mapeada 1:1 desde el archivo `.env/dlunire.type`.

Es la **fuente de verdad única** para la configuración en tiempo de ejecución. Se instancia una sola vez durante el bootstrap y se inyecta donde se necesite (containers, servicios, controladores).

---

## Ubicación

```
src/Core/Data/Env/Settings.php
```

---

## Propiedades

### Base de datos

| Propiedad | Tipo | Default | Descripción |
|-----------|------|---------|-------------|
| `production` | `bool` | `false` | Modo producción (`true`) o desarrollo (`false`) |
| `host` | `string` | `'localhost'` | Host del servidor de base de datos |
| `port` | `int` | `3306` | Puerto del motor de base de datos |
| `username` | `string` | `'default_user'` | Usuario de la base de datos |
| `password` | `string` | `''` | Contraseña de la base de datos |
| `database` | `string` | `'default_database'` | Nombre de la base de datos |
| `charset` | `string` | `'utf8'` | Codificación de caracteres |
| `collation` | `string` | `'utf8_general_ci'` | Colación |
| `drive` | `Drive` | `Drive::MySQL` | Motor de base de datos (enum) |
| `prefix` | `string` | `''` | Prefijo de tablas |

### Correo (opcional)

| Propiedad | Tipo | Default | Descripción |
|-----------|------|---------|-------------|
| `mail_host` | `?string` | `null` | Host SMTP |
| `mail_username` | `?string` | `null` | Usuario SMTP (email remitente) |
| `mail_password` | `?string` | `null` | Contraseña SMTP |
| `mail_port` | `?int` | `null` | Puerto SMTP (465 SSL, 587 TLS) |
| `mail_company_name` | `?string` | `null` | Nombre de la empresa/marca |
| `mail_contact` | `?string` | `null` | Email de contacto para respuestas |

---

## Mapeo desde `.env/dlunire.type`

| Variable de entorno | Propiedad | Tipo | Conversión |
|---------------------|-----------|------|------------|
| `DL_PRODUCTION` | `production` | `bool` | `boolean` |
| `DL_DATABASE_HOST` | `host` | `string` | `string` |
| `DL_DATABASE_PORT` | `port` | `int` | `integer` |
| `DL_DATABASE_USER` | `username` | `string` | `string` |
| `DL_DATABASE_PASSWORD` | `password` | `string` | `string` |
| `DL_DATABASE_NAME` | `database` | `string` | `string` |
| `DL_DATABASE_CHARSET` | `charset` | `string` | `string` |
| `DL_DATABASE_COLLATION` | `collation` | `string` | `string` |
| `DL_DATABASE_DRIVE` | `drive` | `Drive` | `string` → `Drive` enum |
| `DL_PREFIX` | `prefix` | `string` | `string` |
| `MAIL_HOST` | `mail_host` | `?string` | `string` |
| `MAIL_USERNAME` | `mail_username` | `?string` | `email` → `string` |
| `MAIL_PASSWORD` | `mail_password` | `?string` | `string` |
| `MAIL_PORT` | `mail_port` | `?int` | `integer` |
| `MAIL_COMPANY_NAME` | `mail_company_name` | `?string` | `string` |
| `MAIL_CONTACT` | `mail_contact` | `?string` | `email` → `string` |

---

## Uso

### Instanciación manual (testing, scripts)

```php
use DLCore\Core\Data\Env\Settings;
use DLCore\Core\Enums\Drive;

$settings = new Settings(
    production: false,
    host: 'localhost',
    port: 3306,
    username: 'usuario',
    password: 'secreto',
    database: 'mi_bd',
    charset: 'utf8',
    collation: 'utf8_general_ci',
    drive: Drive::MySQL,
    prefix: 'dl_',
    mail_host: 'smtp.ejemplo.com',
    mail_username: 'no-reply@ejemplo.com',
    mail_password: 'clave',
    mail_port: 465,
    mail_company_name: 'Mi Empresa',
    mail_contact: 'contacto@ejemplo.com'
);
```

### Desde el contenedor (producción)

```php
// En un controlador o servicio
$settings = $container->get(Settings::class);

if ($settings->production) {
    // lógica solo producción
}

$dsn = $settings->dsn(); // "mysql:dbname=...;host=...;port=...;charset=..."
```

### Verificar configuración de correo

```php
if ($settings->has_mail_config()) {
    // enviar correo
}
```

---

## Métodos

### `dsn(): string`

Construye el DSN PDO según el motor configurado.

```php
$dsn = $settings->dsn();
// mysql:dbname=mi_bd;host=localhost;port=3306;charset=utf8
// pgsql:dbname=mi_bd;host=localhost;port=5432
// sqlite:/ruta/archivo.sqlite
```

### `has_mail_config(): bool`

Verifica si la configuración de correo está completa (host, usuario, password, puerto no nulos).

```php
if ($settings->has_mail_config()) {
    $mail = new SendMail();
    $mail->send(...);
}
```

---

## Inmutabilidad

`Settings` es **inmutable** (`readonly` properties). Una vez construida, no puede modificarse. Esto garantiza:

- **Thread-safety** (sin estado mutable compartido)
- **Predictibilidad** — la configuración no cambia en runtime
- **Testabilidad** — fácil de mockear en tests

---

## Integración con `DLEnvironment`

El bootstrap crea la instancia única:

```php
// boot/app.php o similar
$env = Environment::get_instance();
$settings = new Settings(
    production: $env->get('DL_PRODUCTION') === 'true',
    host: $env->get('DL_DATABASE_HOST'),
    port: (int) $env->get('DL_DATABASE_PORT'),
    // ... resto de propiedades
);
$container->set(Settings::class, $settings);
```

---

## Variables requeridas vs opcionales

### Requeridas (sin default)

| Variable | Propiedad |
|----------|-----------|
| `DL_PRODUCTION` | `production` |
| `DL_DATABASE_HOST` | `host` |
| `DL_DATABASE_PORT` | `port` |
| `DL_DATABASE_USER` | `username` |
| `DL_DATABASE_PASSWORD` | `password` |
| `DL_DATABASE_NAME` | `database` |
| `DL_DATABASE_DRIVE` | `drive` |

### Opcionales (con default)

| Variable | Propiedad | Default |
|----------|-----------|---------|
| `DL_DATABASE_CHARSET` | `charset` | `utf8` |
| `DL_DATABASE_COLLATION` | `collation` | `utf8_general_ci` |
| `DL_PREFIX` | `prefix` | `''` |
| `MAIL_*` | `mail_*` | `null` |

---

## Generación de `.env/dlunire.type.example`

```bash
# Desde la raíz del proyecto
php -r "
require 'vendor/autoload.php';
use DLCore\Core\Data\Env\EnvSchema;
file_put_contents('.env/dlunire.type.example', DLCore\Core\Data\Env\EnvSchema::generateExample());
"
```

Genera un archivo con todas las variables, tipos, defaults y descripciones listo para copiar.

---

## Validación en runtime

```php
use DLCore\Core\Data\Env\EnvSchema;
use DLCore\Config\Environment;

$env = Environment::get_instance()->get_all();
$errors = EnvSchema::validate($env);

if (!empty($errors)) {
    throw new \RuntimeException('Configuración inválida: ' . implode(', ', $errors));
}
```

---

## Testing

```php
// Test unitario
$settings = new Settings(
    production: true,
    host: 'test-host',
    port: 5432,
    username: 'test',
    password: 'test',
    database: 'test',
    drive: Drive::PostgreSQL
);

assert($settings->production === true);
assert($settings->dsn() === 'pgsql:dbname=test;host=test-host;port=5432');
assert($settings->has_mail_config() === false);
```

---

## Relación con otros componentes

| Componente | Usa `Settings` |
|------------|----------------|
| `DB` / `DatabaseManager` | DSN, credenciales, drive |
| `SendMail` | Configuración SMTP |
| `Credentials` | Prefijo, drive |
| `DLRoute` / Controladores | `$settings->production` para logs, errores |

---

## Versionado

| Versión | Cambios |
|---------|---------|
| 1.0.0 | Versión inicial |
| 1.1.0 | Añadido `Drive` enum, método `dsn()` |
| 1.2.0 | Añadido `has_mail_config()`, propiedades `readonly` |

---

## Referencias

- [`.env/dlunire.type`](../README.md#variables-de-entorno)
- [`Drive` enum](../Core/Enums/Drive.md)
- [`DLEnvironment`](../Config/DLEnvironment.md)
- [`DatabaseManager`](../Config/DatabaseManager.md)