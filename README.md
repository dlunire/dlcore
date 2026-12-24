# DLCore — Kernel de DLUnire / DLUnire Core Kernel

[![Version](https://img.shields.io/packagist/v/dlunire/dlcore?label=version)](https://packagist.org/packages/dlunire/dlcore)
[![PHP Version](https://img.shields.io/packagist/php-v/dlunire/dlcore)](https://php.net/)
[![License](https://img.shields.io/packagist/l/dlunire/dlcore)](LICENSE)
[![Downloads](https://img.shields.io/packagist/dt/dlunire/dlcore)](https://packagist.org/packages/dlunire/dlcore)

## Español

### Dependencia de Infraestructura

DLCore **requiere DLRoute como proveedor del contexto de ejecución**.
Esto incluye, pero no se limita a:

* Resolución del *document root*
* Contexto del entorno de servidor
* Resolución base del sistema de archivos y rutas

DLCore **no inicializa ni define el entorno de ejecución**.
Su responsabilidad es **consumir dicho entorno de forma determinista**, delegando esta tarea a DLRoute como capa de infraestructura.

Esta dependencia es **intencional y estructural**, y forma parte del diseño arquitectónico del framework.
**DLRoute** actúa como la capa inferior que abstrae el entorno de ejecución, mientras que **DLCore** construye sobre dicho contexto sin duplicar responsabilidades.

---

### Estado actual (v2.2.x)

**Versión estable actual:** `v2.2.0` (2026-07-11)  
**PHP mínimo:** `8.3+`  
**Licencia:** AGPL-3.0-or-later (+ licencia comercial opcional)  
**Dependencias obligatorias:** `dlunire/dlroute ^2.0`, `dlunire/dlstorage ^0.2.2`

### Características principales (v2.2.x)

| Módulo | Clases clave | Descripción |
|--------|--------------|-------------|
| **Base de datos / ORM** | `DB`, `Model`, `AbstractModel`, `ModelQuery`, `QueryBuilder`, `DBProperties` | Query builder fluido, ORM con convenciones, subconsultas, paginación segura (`DEFAULT_GET_LIMIT = 1000`), `get()` / `all()` / `paginate()` / `first()` / `count()` / `max()` / `min()` / `last()` / `show_tables()` |
| **Constructor de predicados** | `Predicate`, `Operator`, `Range`, `Paginate`, `Equality`, `Relational`, `Pattern`, `Nullity`, `LogicalOperator`, `AggregateExtreme` | API tipada para `WHERE` / `HAVING` / `BETWEEN` / `IN` con operadores cerrados (sin interpolación SQL) |
| **Validación SQL** | `SQLIdentifierValidator`, `SymbolTable` | Autómata byte-a-byte para identificadores (previene inyección) |
| **Entorno tipado** | `Environment`, `Credentials`, `DLEnvironment`, `DLVarTypes`, `DLValues`, `EntropyValue`, `DLCredentials` | `.env.type` con tipos `string`, `integer`, `boolean`, `email`, `uuid`, `float`, `numeric`, `null`; validación estricta; fallback a `getenv()` |
| **Plantillas** | `DLTemplate`, `DLView`, `DLMarkdown` | Sintaxis tipo Blade (`@base`, `@section`, `@print`, `@foreach`, `@if`, `@json`, `@markdown`), caché en `.build/`, Markdown via `league/commonmark` |
| **Autenticación** | `DLAuth`, `DLUser`, `DLCookie`, `DLRecaptcha`, `DLAuthOptions`, `AuthInterface` | Login con token rotativo, cookies seguras (SameSite, HttpOnly, Secure), reCAPTCHA v2/v3, opciones configurables |
| **Credenciales cifradas** | `EncryptedCredentials`, `SystemCredentials`, `EntropyValue` | Contenedores `.dlstorage` con entropía persistente en `$HOME`; separación código/secreto/payload |
| **Correo** | `SendMail` | PHPMailer (SMTP/SMTPS), plantillas Markdown, CC/BCC, reply-to |
| **Bootstrap** | `Project` | `Project::run(autoload_routes: bool)` — carga constants, helpers, routes, ejecuta DLRoute |
| **Rutas/Path** | `Path`, `BasePath` | Resolución portable, normalización, `ensure_dir`, `ensure_container_dir`, `get_home_dir`, `build_home_path` |
| **URLs** | `BaseURL` | Parser RFC 3986 + WHATWG con esquema blanco (http, https, ftp, sftp, file, rtmp, icecast, hls, ws, wss, mailto, tel, data, git, ssh, ipfs, magnet, bitcoin, ethereum, coap, mqtt, etc.) |
| **CORS / Autorizaciones** | `Authorizations`, `AuthorizationsInterface` | Lista blanca de dominios, headers CORS, validación `DL_TOKEN` (Bearer) |
| **Logging** | `Logs` | Escritura JSON en `/logs/` |
| **Tiempo** | `DLTime` | `now()`, `now_string()`, `now_for_filename()`, `unix_microtime()`, `utc()` (inmutable, `DateTimeImmutable`) |
| **Excepciones** | `InvalidSQLFormatException`, `AuthorizationException`, `InvalidDate`, `InvalidPath`, `InvalidTypeException`, `URLException`, `FileNotFoundException` | Errores tipados con códigos HTTP y detalles seguros |

---

### Arquitectura en capas

```
┌─────────────────────────────────────┐
│  Su código (App)                    │  Controladores, Modelos, Plantillas
├─────────────────────────────────────┤
│  DLCore (Kernel)                    │  ORM, Plantillas, Auth, .env.type,
│  dlunire/dlcore                     │  Bootstrap, Credenciales, Correo
├─────────────────────────────────────┤
│  DLRoute (Infraestructura HTTP)     │  Contexto servidor, Rutas, Peticiones,
│  dlunire/dlroute ^2.0               │  Uploads, SVG sanitize, Servidor
├─────────────────────────────────────┤
│  DLStorage (Persistencia binaria)   │  Contenedores .dlstorage, Entropía,
│  dlunire/dlstorage ^0.2.2           │  EncryptedCredentials
└─────────────────────────────────────┘
```

---

### Instalación

```bash
composer require dlunire/dlcore
```

> **Importante:** Debe tener Composer instalado. Si no lo tiene, [visite el sitio oficial de Composer](https://getcomposer.org).

---

### Inicio rápido (5 pasos)

```bash
# 1. Requerir el kernel
composer require dlunire/dlcore

# 2. Configurar entorno (.env.type en la raíz)
cat > .env.type <<'EOF'
DL_PRODUCTION: boolean = false
DL_LIFETIME: integer = 3800
EOF
# Opcional para BD: DL_DATABASE_HOST, DL_DATABASE_PORT, DL_DATABASE_USER,
# DL_DATABASE_PASSWORD, DL_DATABASE_NAME, DL_DATABASE_DRIVE, DL_PREFIX
# Opcional para correo: MAIL_HOST, MAIL_USERNAME, MAIL_PASSWORD, MAIL_PORT,
# MAIL_COMPANY_NAME, MAIL_CONTACT
# Opcional reCAPTCHA: G_SECRET_KEY, G_SITE_KEY
```

```php
// 3. Punto de entrada (public/index.php)
<?php
use DLCore\Boot\Project;

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';

Project::run(); // autoload_routes: true por defecto
```

```php
// 4. Registrar una ruta (routes/web.php)
<?php
use DLRoute\Requests\DLRoute;

DLRoute::get('/api/health', fn() => ['status' => 'ok']);
```

```php
// 5. (Opcional) Modelo ORM
<?php
namespace App\Models;
use DLCore\Database\Model;
final class Products extends Model {} // tabla: dl_products (prefijo DL_PREFIX)
```

```bash
# 6. Levantar servidor (document root = public/)
php -S localhost:8000 -t public/
# → GET http://localhost:8000/api/health
```

---

### Variables de entorno (`.env.type`)

```dotenv
# Núcleo
DL_PRODUCTION: boolean = false
DL_LIFETIME: integer = 3800
DL_CORS_ORIGINS: string = "https://midominio.com,https://otro.com"

# Base de datos (requerida para ORM)
DL_DATABASE_HOST: string = "localhost"
DL_DATABASE_PORT: integer = 3306
DL_DATABASE_USER: string = "usuario"
DL_DATABASE_PASSWORD: string = "clave"
DL_DATABASE_NAME: string = "basedatos"
DL_DATABASE_CHARSET: string = "utf8"
DL_DATABASE_COLLATION: string = "utf8_general_ci"
DL_DATABASE_DRIVE: string = "mysql"   # mysql | mariadb | pgsql | sqlite
DL_PREFIX: string = "dl_"

# Correo
MAIL_HOST: string = "smtp.ejemplo.com"
MAIL_USERNAME: email = "no-reply@ejemplo.com"
MAIL_PASSWORD: string = "clave_smtp"
MAIL_PORT: integer = 465
MAIL_COMPANY_NAME: string = "Mi Marca"
MAIL_CONTACT: email = "contacto@ejemplo.com"

# reCAPTCHA (opcional)
G_SECRET_KEY: string = "<clave_secreta>"
G_SITE_KEY: string = "<clave_sitio>"

# Token API (opcional, para Authorizations::validate_token)
DL_TOKEN: string = "token-largo-seguro"
```

> Para resaltado de sintaxis en VS Code: [DL Typed Environment extension](https://open-vsx.org/extension/dlunire/dlunire-envtype)

---

### Modelos y consultas (ORM)

```php
<?php
namespace App\Models;
use DLCore\Database\Model;

final class Products extends Model {}

// Cambiar tabla
final class Products extends Model {
    protected static ?string $table = "tabla_personalizada";
}

// Subconsulta como tabla
final class Products extends Model {
    protected static ?string $table = "SELECT * FROM products WHERE active = 1";
}
```

```php
// Desde un controlador
use DLCore\Core\BaseController;
use App\Models\Products;

final class ProductController extends BaseController {
    public function list(): array {
        $page = $this->get_integer('page') ?? 1;
        return [
            'count'    => Products::count(),
            'paginate' => Products::paginate($page, 20),
            'first'    => Products::first(),
            'all'      => Products::all(),           // ¡Cuidado! Sin límite
            'get'      => Products::get(),           // Tope 1000 por defecto
            'where'    => Products::where(
                \DLCore\Core\Data\SQL\Predicate::equal('status', '1')
            )->get(),
            'between'  => Products::between(
                'price',
                \DLCore\Core\Data\SQL\Range::new('100', '500')
            )->paginate(1, 10),
        ];
    }
}
```

---

### Plantillas (`resources/*.template.html`)

```blade
{{-- resources/layouts/base.template.html --}}
<!DOCTYPE html>
<html>
<head>
    <title>@print('title')</title>
</head>
<body>
    @print('content')
</body>
</html>

{{-- resources/products/list.template.html --}}
@base('layouts/base')

@section('title')
    Listado de productos
@endsection

@section('content')
    <h1>Productos</h1>
    @foreach($products as $product)
        <div>{{ $product->name }}</div>
    @endforeach
@endsection
```

```php
// En controlador o ruta
use DLCore\Core\Output\View;
return View::get('products/list', ['products' => $products]);
```

**Directivas disponibles:** `@base`, `@section`/`@endsection`, `@print`, `@foreach`/`@endforeach`, `@for`/`@endfor`, `@if`/`@elseif`/`@else`/`@endif`, `@php`/`@endphp`, `@json($array, 'pretty'?)`, `@markdown('archivo')`, `{{ $var }}` (escapado), `{!! $var !!}` (raw).

---

### Autenticación

```php
use DLCore\Auth\DLAuth;
use DLCore\Auth\DLUser;

class Users extends DLUser {
    public function capture_credentials(): void {
        $auth = DLAuth::get_instance();
        $this->set_username($this->get_required('username'));
        $this->set_password($this->get_required('password'));
        $auth->auth($this, [
            "username_field" => 'username',
            "password_field" => 'password',
            "token_field"    => 'token'
        ]);
    }
}
```

```php
// En controlador protegido
public function dashboard(): array {
    $auth = DLAuth::get_instance();
    $auth->logged(fn() => [
        'user' => $this->http->get_session_user() // o según implementación
    ]);
    $auth->not_logged(fn() => http_response_code(401));
}
```

---

### Credenciales cifradas (DLStorage)

```php
use DLCore\Auth\EncryptedCredentials;

$install = new EncryptedCredentials();
$entropy = $install->get_key_entropy('file_path'); // Genera/persiste en $HOME/.dlunire/...
// $entropy es la llave raíz (40 bytes aleatorios)
```

---

### Correo

```php
use DLCore\HttpRequest\SendMail;

$mail = new SendMail();
$mail->set_markdown(true); // Opcional: body en Markdown
$result = $mail->send(
    email: 'destino@ejemplo.com',
    body: '# Hola **mundo**',
    subject: 'Asunto',
    name: 'Nombre',
    lastname: 'Apellido'
);
// $result = ['status' => true, 'message' => 'Envío exitoso...']
```

---

### Rutas avanzadas (DLRoute)

```php
use DLRoute\Requests\DLRoute;
use DLCore\Core\Data\SQL\Predicate;
use DLCore\Core\Data\SQL\Range;

DLRoute::get('/db/{page}', function (object $params) {
    return \DLCore\Database\AbstractModel::between(
        field: 'id',
        range: Range::new('1', '10')
    )->paginate(page: $params->page ?? 1, rows: 3);
})->filter_by_type(['page' => 'integer']);
```

---

### Documentación

| Referencia | Enlace |
|------------|--------|
| **Documentación DLCore v3 (en preparación)** | [`docs/v3/README.md`](docs/v3/README.md) |
| **Tutorial progresivo v2 (27 cap.)** | [`docs/v2/tutorial/README.md`](docs/v2/tutorial/README.md) |
| **DLConfig** | [`docs/v2/DLConfig.md`](docs/v2/DLConfig.md) |
| **DLDatabase** | [`docs/v2/DLDatabase.md`](docs/v2/DLDatabase.md) |
| **DLRequest** | [`docs/v2/DLRequest.md`](docs/v2/DLRequest.md) |
| **Sintaxis de plantillas** | [`docs/v2/README.md`](docs/v2/README.md) |
| **DLProtocol** | [`docs/v2/DLProtocol.md`](docs/v2/DLProtocol.md) |
| **DLUser** | [`docs/v2/DLUser.md`](docs/v2/DLUser.md) |
| **Política de datos (Ley 1581)** | [`docs/POLITICA-DATOS.md`](docs/POLITICA-DATOS.md) |
| **Licencia comercial** | [`docs/LICENCIA-COMERCIAL.md`](docs/LICENCIA-COMERCIAL.md) |

**Capa de infraestructura:** [DLRoute](https://github.com/dlunire/dlroute) — enrutamiento, peticiones HTTP, [subida de archivos / saneamiento SVG](https://github.com/dlunire/dlroute/blob/master/documentation/Request/DLUpload-ES.md).

---

### Licencia

DLCore se distribuye bajo **AGPL-3.0-or-later** (ver [`LICENSE`](LICENSE)).
Para uso en productos de código cerrado desplegados a terceros por red (SaaS, APIs comerciales, paneles privados), se ofrece **licencia comercial** (pago único, sin suscripciones).

Ver guía completa: [`docs/LICENCIA-COMERCIAL.md`](docs/LICENCIA-COMERCIAL.md) · [store.dlunire.dev](https://store.dlunire.dev/)

---

## English

### Infrastructure Dependency

DLCore **requires DLRoute as the execution context provider**.
This includes, but is not limited to:

* Document root resolution
* Server environment context
* Base filesystem and path resolution

DLCore **does not initialize nor define the execution environment**.
Its responsibility is to **consume that environment deterministically**, delegating this role to DLRoute as the infrastructure layer.

This dependency is **intentional and structural**, and is part of the framework's architectural design.
DLRoute acts as the lower-level layer that abstracts the execution environment, while DLCore builds on top of that context without duplicating responsibilities.

---

### Current status (v2.2.x)

**Current stable version:** `v2.2.0` (2026-07-11)  
**Minimum PHP:** `8.3+`  
**License:** AGPL-3.0-or-later (+ optional commercial license)  
**Required dependencies:** `dlunire/dlroute ^2.0`, `dlunire/dlstorage ^0.2.2`

### Key Features (v2.2.x)

| Module | Key Classes | Description |
|--------|-------------|-------------|
| **Database / ORM** | `DB`, `Model`, `AbstractModel`, `ModelQuery`, `QueryBuilder`, `DBProperties` | Fluent query builder, ORM with conventions, subqueries, safe pagination (`DEFAULT_GET_LIMIT = 1000`), `get()` / `all()` / `paginate()` / `first()` / `count()` / `max()` / `min()` / `last()` / `show_tables()` |
| **Predicate Builder** | `Predicate`, `Operator`, `Range`, `Paginate`, `Equality`, `Relational`, `Pattern`, `Nullity`, `LogicalOperator`, `AggregateExtreme` | Typed API for `WHERE` / `HAVING` / `BETWEEN` / `IN` with closed operator sets (no SQL interpolation) |
| **SQL Validation** | `SQLIdentifierValidator`, `SymbolTable` | Byte-by-byte automaton for identifiers (prevents injection) |
| **Typed Environment** | `Environment`, `Credentials`, `DLEnvironment`, `DLVarTypes`, `DLValues`, `EntropyValue`, `DLCredentials` | `.env.type` with types `string`, `integer`, `boolean`, `email`, `uuid`, `float`, `numeric`, `null`; strict validation; `getenv()` fallback |
| **Templates** | `DLTemplate`, `DLView`, `DLMarkdown` | Blade-like syntax (`@base`, `@section`, `@print`, `@foreach`, `@if`, `@json`, `@markdown`), `.build/` cache, Markdown via `league/commonmark` |
| **Authentication** | `DLAuth`, `DLUser`, `DLCookie`, `DLRecaptcha`, `DLAuthOptions`, `AuthInterface` | Login with rotating token, secure cookies (SameSite, HttpOnly, Secure), reCAPTCHA v2/v3, configurable options |
| **Encrypted Credentials** | `EncryptedCredentials`, `SystemCredentials`, `EntropyValue` | `.dlstorage` containers with persistent entropy in `$HOME`; code/secret/payload separation |
| **Email** | `SendMail` | PHPMailer (SMTP/SMTPS), Markdown templates, CC/BCC, reply-to |
| **Bootstrap** | `Project` | `Project::run(autoload_routes: bool)` — loads constants, helpers, routes, runs DLRoute |
| **Paths** | `Path`, `BasePath` | Portable resolution, normalization, `ensure_dir`, `ensure_container_dir`, `get_home_dir`, `build_home_path` |
| **URLs** | `BaseURL` | RFC 3986 + WHATWG parser with scheme allowlist (http, https, ftp, sftp, file, rtmp, icecast, hls, ws, wss, mailto, tel, data, git, ssh, ipfs, magnet, bitcoin, ethereum, coap, mqtt, etc.) |
| **CORS / Authorizations** | `Authorizations`, `AuthorizationsInterface` | Domain allowlist, CORS headers, `DL_TOKEN` (Bearer) validation |
| **Logging** | `Logs` | JSON writing to `/logs/` |
| **Time** | `DLTime` | `now()`, `now_string()`, `now_for_filename()`, `unix_microtime()`, `utc()` (immutable, `DateTimeImmutable`) |
| **Exceptions** | `InvalidSQLFormatException`, `AuthorizationException`, `InvalidDate`, `InvalidPath`, `InvalidTypeException`, `URLException`, `FileNotFoundException` | Typed errors with HTTP codes and safe details |

---

### Layered Architecture

```
┌─────────────────────────────────────┐
│  Your code (App)                    │  Controllers, Models, Templates
├─────────────────────────────────────┤
│  DLCore (Kernel)                    │  ORM, Templates, Auth, .env.type,
│  dlunire/dlcore                     │  Bootstrap, Credentials, Email
├─────────────────────────────────────┤
│  DLRoute (HTTP Infrastructure)      │  Server context, Routes, Requests,
│  dlunire/dlroute ^2.0               │  Uploads, SVG sanitize, Server
├─────────────────────────────────────┤
│  DLStorage (Binary Persistence)     │  .dlstorage containers, Entropy,
│  dlunire/dlstorage ^0.2.2           │  EncryptedCredentials
└─────────────────────────────────────┘
```

---

### Installation

```bash
composer require dlunire/dlcore
```

> **Important:** You must have Composer installed. If you don't, [visit Composer's official website](https://getcomposer.org).

---

### Quick Start (5 steps)

```bash
# 1. Require the kernel
composer require dlunire/dlcore

# 2. Configure environment (.env.type at root)
cat > .env.type <<'EOF'
DL_PRODUCTION: boolean = false
DL_LIFETIME: integer = 3800
EOF
# Optional for DB: DL_DATABASE_HOST, DL_DATABASE_PORT, DL_DATABASE_USER,
# DL_DATABASE_PASSWORD, DL_DATABASE_NAME, DL_DATABASE_DRIVE, DL_PREFIX
# Optional for mail: MAIL_HOST, MAIL_USERNAME, MAIL_PASSWORD, MAIL_PORT,
# MAIL_COMPANY_NAME, MAIL_CONTACT
# Optional reCAPTCHA: G_SECRET_KEY, G_SITE_KEY
```

```php
// 3. Entry point (public/index.php)
<?php
use DLCore\Boot\Project;

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';

Project::run(); // autoload_routes: true by default
```

```php
// 4. Register a route (routes/web.php)
<?php
use DLRoute\Requests\DLRoute;

DLRoute::get('/api/health', fn() => ['status' => 'ok']);
```

```php
// 5. (Optional) ORM Model
<?php
namespace App\Models;
use DLCore\Database\Model;
final class Products extends Model {} // table: dl_products (prefix DL_PREFIX)
```

```bash
# 6. Start server (document root = public/)
php -S localhost:8000 -t public/
# → GET http://localhost:8000/api/health
```

---

### Environment Variables (`.env.type`)

```dotenv
# Core
DL_PRODUCTION: boolean = false
DL_LIFETIME: integer = 3800
DL_CORS_ORIGINS: string = "https://mydomain.com,https://other.com"

# Database (required for ORM)
DL_DATABASE_HOST: string = "localhost"
DL_DATABASE_PORT: integer = 3306
DL_DATABASE_USER: string = "user"
DL_DATABASE_PASSWORD: string = "password"
DL_DATABASE_NAME: string = "database"
DL_DATABASE_CHARSET: string = "utf8"
DL_DATABASE_COLLATION: string = "utf8_general_ci"
DL_DATABASE_DRIVE: string = "mysql"   # mysql | mariadb | pgsql | sqlite
DL_PREFIX: string = "dl_"

# Email
MAIL_HOST: string = "smtp.example.com"
MAIL_USERNAME: email = "no-reply@example.com"
MAIL_PASSWORD: string = "smtp_password"
MAIL_PORT: integer = 465
MAIL_COMPANY_NAME: string = "My Brand"
MAIL_CONTACT: email = "contact@example.com"

# reCAPTCHA (optional)
G_SECRET_KEY: string = "<secret_key>"
G_SITE_KEY: string = "<site_key>"

# API Token (optional, for Authorizations::validate_token)
DL_TOKEN: string = "long-secure-token"
```

> For syntax highlighting in VS Code: [DL Typed Environment extension](https://open-vsx.org/extension/dlunire/dlunire-envtype)

---

### Models & Queries (ORM)

```php
<?php
namespace App\Models;
use DLCore\Database\Model;

final class Products extends Model {}

// Custom table
final class Products extends Model {
    protected static ?string $table = "custom_table";
}

// Subquery as table
final class Products extends Model {
    protected static ?string $table = "SELECT * FROM products WHERE active = 1";
}
```

```php
// From a controller
use DLCore\Core\BaseController;
use App\Models\Products;

final class ProductController extends BaseController {
    public function list(): array {
        $page = $this->get_integer('page') ?? 1;
        return [
            'count'    => Products::count(),
            'paginate' => Products::paginate($page, 20),
            'first'    => Products::first(),
            'all'      => Products::all(),           // Warning! No limit
            'get'      => Products::get(),           // 1000-row safety cap by default
            'where'    => Products::where(
                \DLCore\Core\Data\SQL\Predicate::equal('status', '1')
            )->get(),
            'between'  => Products::between(
                'price',
                \DLCore\Core\Data\SQL\Range::new('100', '500')
            )->paginate(1, 10),
        ];
    }
}
```

---

### Templates (`resources/*.template.html`)

```blade
{{-- resources/layouts/base.template.html --}}
<!DOCTYPE html>
<html>
<head>
    <title>@print('title')</title>
</head>
<body>
    @print('content')
</body>
</html>

{{-- resources/products/list.template.html --}}
@base('layouts/base')

@section('title')
    Product List
@endsection

@section('content')
    <h1>Products</h1>
    @foreach($products as $product)
        <div>{{ $product->name }}</div>
    @endforeach
@endsection
```

```php
// In controller or route
use DLCore\Core\Output\View;
return View::get('products/list', ['products' => $products]);
```

**Available directives:** `@base`, `@section`/`@endsection`, `@print`, `@foreach`/`@endforeach`, `@for`/`@endfor`, `@if`/`@elseif`/`@else`/`@endif`, `@php`/`@endphp`, `@json($array, 'pretty'?)`, `@markdown('file')`, `{{ $var }}` (escaped), `{!! $var !!}` (raw).

---

### Authentication

```php
use DLCore\Auth\DLAuth;
use DLCore\Auth\DLUser;

class Users extends DLUser {
    public function capture_credentials(): void {
        $auth = DLAuth::get_instance();
        $this->set_username($this->get_required('username'));
        $this->set_password($this->get_required('password'));
        $auth->auth($this, [
            "username_field" => 'username',
            "password_field" => 'password',
            "token_field"    => 'token'
        ]);
    }
}
```

```php
// In protected controller
public function dashboard(): array {
    $auth = DLAuth::get_instance();
    $auth->logged(fn() => [
        'user' => $this->http->get_session_user() // or per implementation
    ]);
    $auth->not_logged(fn() => http_response_code(401));
}
```

---

### Encrypted Credentials (DLStorage)

```php
use DLCore\Auth\EncryptedCredentials;

$install = new EncryptedCredentials();
$entropy = $install->get_key_entropy('file_path'); // Generates/persists in $HOME/.dlunire/...
// $entropy is the root key (40 random bytes)
```

---

### Email

```php
use DLCore\HttpRequest\SendMail;

$mail = new SendMail();
$mail->set_markdown(true); // Optional: body in Markdown
$result = $mail->send(
    email: 'to@example.com',
    body: '# Hello **world**',
    subject: 'Subject',
    name: 'First',
    lastname: 'Last'
);
// $result = ['status' => true, 'message' => 'Email sent successfully...']
```

---

### Advanced Routes (DLRoute)

```php
use DLRoute\Requests\DLRoute;
use DLCore\Core\Data\SQL\Predicate;
use DLCore\Core\Data\SQL\Range;

DLRoute::get('/db/{page}', function (object $params) {
    return \DLCore\Database\AbstractModel::between(
        field: 'id',
        range: Range::new('1', '10')
    )->paginate(page: $params->page ?? 1, rows: 3);
})->filter_by_type(['page' => 'integer']);
```

---

### Documentation

| Reference | Link |
|-----------|------|
| **DLCore v3 Documentation (in preparation)** | [`docs/v3/README.md`](docs/v3/README.md) |
| **Progressive Tutorial v2 (27 chapters)** | [`docs/v2/tutorial/README.md`](docs/v2/tutorial/README.md) |
| **DLConfig** | [`docs/v2/DLConfig.md`](docs/v2/DLConfig.md) |
| **DLDatabase** | [`docs/v2/DLDatabase.md`](docs/v2/DLDatabase.md) |
| **DLRequest** | [`docs/v2/DLRequest.md`](docs/v2/DLRequest.md) |
| **Template Syntax** | [`docs/v2/README.md`](docs/v2/README.md) |
| **DLProtocol** | [`docs/v2/DLProtocol.md`](docs/v2/DLProtocol.md) |
| **DLUser** | [`docs/v2/DLUser.md`](docs/v2/DLUser.md) |
| **Data Policy (Law 1581, Colombia)** | [`docs/POLITICA-DATOS.md`](docs/POLITICA-DATOS.md) |
| **Commercial License** | [`docs/LICENCIA-COMERCIAL.md`](docs/LICENCIA-COMERCIAL.md) |

**Infrastructure layer:** [DLRoute](https://github.com/dlunire/dlroute) — routing, HTTP requests, [file uploads / SVG sanitization](https://github.com/dlunire/dlroute/blob/master/documentation/Request/DLUpload-ES.md).

---

### License

DLCore is distributed under **AGPL-3.0-or-later** (see [`LICENSE`](LICENSE)).
For use in closed-source products deployed to third parties over the network (SaaS, commercial APIs, private panels), a **commercial license** is offered (one-time payment, no subscriptions).

Full guide: [`docs/LICENCIA-COMERCIAL.md`](docs/LICENCIA-COMERCIAL.md) · [store.dlunire.dev](https://store.dlunire.dev/)

---

## Historial de versiones / Changelog

Ver [`CHANGELOG.md`](CHANGELOG.md) para el registro completo de cambios.

### Resumen de versiones principales

| Versión | Fecha | Cambios clave |
|---------|-------|---------------|
| **v2.2.x** | 2026-07-11 | CSP + nonce en welcome, `Model::all()` / `DB::all()`, tope de seguridad `get()` (1000), rediseño UI welcome, `$route` en plantillas, favicons SVG, `dlstorage ^0.2.2` |
| **v2.1.x** | 2026-07-10 | Fix firma `AuthInterface::auth()` (PHP 8+), `dlroute v2.0.2` (symlink Windows), tutorial progresivo 27 caps., eliminación `enshrined/svg-sanitize` |
| **v2.0.0** | 2026-07-05 | **BREAKING:** Licencia MIT → AGPL-3.0-or-later, modelo dual licensing, `Project::run(autoload_routes)` |
| **v1.x** | 2025-04 a 2025-10 | Versiones iniciales, integración DLStorage, ORM básico, plantillas, auth |

---

## Versiones anteriores (documentación legacy)

La documentación de la versión actual está en [`docs/v2/`](docs/v2/) y [`docs/v2/tutorial/`](docs/v2/tutorial/) cubre funcionalidades de versiones anteriores (v1.x, v2.0, v2.1) que **siguen siendo válidas** salvo donde se indique lo contrario. La documentación de la versión 3 queda reservada en [`docs/v3/`](docs/v3/README.md). Los cambios breaking se documentan en el CHANGELOG.

- **v1.x / v2.0:** Sintaxis de plantillas, variables de entorno básicas, ORM simple, autenticación legado (`DLUser` con `crearHash`/`autenticar`), `DLProtocol`, `DLSubir`/`DLUploads`, `DLCalendario`.
- **v2.1:** Tutorial completo, `AuthInterface` fix, `dlroute ^2.0`.
- **v2.2:** CSP/nonce, `Model::all()`, tope `get()`, `DLTemplate`/`DLView` modernizado, `BaseURL` RFC 3986, `Predicate`/`Operator`/`Range`/`Paginate`, Enums SQL, `SQLIdentifierValidator`, `DLTime`, `EntropyValue`/`EncryptedCredentials`.

> **Nota:** Las clases `DLHost` y `DLProtocol` en `src/HttpRequest/` están **deprecadas** desde v0.1.56. Use `DLRoute\Server\DLHost` en su lugar.

---

## Contribuir

1. Fork del repositorio
2. Cree una rama (`git checkout -b feature/nueva-funcionalidad`)
3. Commit sus cambios (`git commit -am 'Agrega nueva funcionalidad'`)
4. Push a la rama (`git push origin feature/nueva-funcionalidad`)
5. Abra un Pull Request

---

## Soporte y contacto

- **Issues:** [GitHub Issues](https://github.com/dlunire/dlcore/issues)
- **Email:** [info@dlunire.dev](mailto:info@dlunire.dev)
- **Web:** [dlunire.dev](https://dlunire.dev/)
- **Tienda/Licencias:** [store.dlunire.dev](https://store.dlunire.dev/)
- **WhatsApp:** +57 302 648 8528

---

**DLUnire** — David E Luna M · NIT 700551569-1 · Matrícula mercantil 10007069 (Colombia)