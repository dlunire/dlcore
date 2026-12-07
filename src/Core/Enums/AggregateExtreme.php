<?php

declare(strict_types=1);

namespace DLCore\Core\Enums;

/**
 * Funciones de agregación SQL que devuelven un valor extremo de una columna.
 *
 * El valor de cada caso es el literal SQL de la función, por lo que puede interpolarse directamente en la
 * consulta mediante `$case->value`, sin necesidad de normalizar el texto (por ejemplo, con `strtoupper`).
 *
 * @package DLCore\Core\Enums
 *
 * @version v1.0.0
 * @license AGPL-3.0-or-later
 * @author David E Luna M <info@dlunire.dev>
 * @copyright Copyright (c) 2026 DLUnire
 *
 * @example
 * $query = "SELECT {$mode->value}(price) AS price FROM products";
 */
enum AggregateExtreme: string {

    /**
     * Devuelve el valor mínimo de la columna: `MIN(column)`.
     */
    case MIN = 'MIN';

    /**
     * Devuelve el valor máximo de la columna: `MAX(column)`.
     */
    case MAX = 'MAX';
}
