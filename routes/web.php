<?php

declare(strict_types=1);

use DLCore\Core\Data\SQL\Predicate;
use DLCore\Core\Data\SQL\Range;
use DLCore\Core\Output\View;
use DLCore\Core\Validators\SQLIdentifierValidator;
use DLCore\Database\AbstractModel;
use DLRoute\Core\Routing\Router;
use DLRoute\Requests\DLRoute;

/** @var callable(string=): string $route */
$route = Router::to(...);

/**
 * Nonce CSP por petición (hex, apto para atributo HTML y cabecera).
 */
function dlcore_csp_nonce(): string {
    return bin2hex(random_bytes(32));
}

/**
 * Política CSP de la página de bienvenida.
 */
function dlcore_welcome_csp(string $nonce): string {
    return implode('; ', [
        "default-src 'self'",
        "script-src 'self' 'nonce-{$nonce}' https://static.cloudflareinsights.com",
        "style-src 'self' 'nonce-{$nonce}' https://fonts.googleapis.com",
        "font-src 'self' https://fonts.gstatic.com",
        "img-src 'self' data:",
        "connect-src 'self' https://cloudflareinsights.com",
        "object-src 'none'",
        "base-uri 'self'",
        "form-action 'self'",
        "frame-ancestors 'none'",
        // 'upgrade-insecure-requests',
    ]);
}

/**
 * Envía Content-Security-Policy (cabecera HTTP).
 */
function dlcore_send_welcome_csp(string $csp): void {
    header("Content-Security-Policy: {$csp}");
}

DLRoute::get(uri: '/', controller: function () use ($route): string {
    $token = dlcore_csp_nonce();
    $csp = dlcore_welcome_csp($token);
    dlcore_send_welcome_csp($csp);

    return View::get('welcome', [
        'route' => $route,
        'token' => $token,
        'csp' => $csp,
    ]);
});

DLRoute::get('/testing', function (): void {

    try {
        SQLIdentifierValidator::new('dfads@`')->validate();
    } catch (InvalidArgumentException $error) {
        echo $error->getMessage() . "\n";
    }
    return;
}, [], 'text/plain');

// DLRoute::get(
//     uri: '/db',
//     controller: fn() => AbstractModel::where(predicate: Predicate::equal(
//         field: 'id',
//         value: '3'
//     ))->paginate(
//         page: 1,
//         rows: 20
//     )
// );

DLRoute::get(
    uri: "/db/{page}",
    controller: function (object $params) {
        return [
            "model" => AbstractModel::between(
                field: 'id',
                range: Range::new(
                    from: '1',
                    to: '10'
                ),
            )->paginate(
                page: $params->page ?? 1,
                rows: 3
            ),
            "params" => $params
        ];
    }
)->filter_by_type(
    ["page" => "integer"]
);
