<?php

declare(strict_types=1);

namespace DLCore\Core\Enums;

/**
 * Operadores SQL de coincidencia de patrones sobre texto.
 *
 * ```
 * Pattern = { LIKE, NOT LIKE, REGEXP, NOT REGEXP }
 * ```
 *
 * El patrón nunca se interpola en la consulta: debe enviarse como parámetro
 * preparado (`:key`).
 *
 * @package DLCore\Core\Enums
 *
 * @author David E Luna M <info@dlunire.dev>
 * @copyright 2026 DLUnire
 * @version v1.0.0
 * @since 3.0.0
 * @license AGPL-3.0-or-later
 *
 * @example
 * $condition = "name {$operator->value} :name";
 */
enum Pattern: string {

    /**
     * Coincide con el patrón, con comodines `%` y `_`: `a LIKE b`.
     */
    case LIKE = "LIKE";

    /**
     * No coincide con el patrón: `a NOT LIKE b`.
     */
    case NOT_LIKE = "NOT LIKE";

    /**
     * Coincide con la expresión regular: `a REGEXP b`.
     *
     * Solo está disponible en MySQL y MariaDB.
     */
    case REGEXP = 'REGEXP';

    /**
     * No coincide con la expresión regular: `a NOT REGEXP b`.
     *
     * Solo está disponible en MySQL y MariaDB.
     */
    case NOT_REGEXP = "NOT REGEXP";
}
