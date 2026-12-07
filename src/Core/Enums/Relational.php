<?php

declare(strict_types=1);

namespace DLCore\Core\Enums;

/**
 * Operadores relacionales SQL para comparar el orden de dos valores.
 *
 * ```
 * Relational = { <, <=, >, >= }
 * ```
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
 * $condition = "price {$operator->value} :price";
 */
enum Relational: string {

    /**
     * Menor que: `a < b`.
     */
    case LESS_THAN = "<";

    /**
     * Menor o igual que: `a <= b`.
     */
    case LESS_THAN_OR_EQUAL = "<=";

    /**
     * Mayor que: `a > b`.
     */
    case GREATER_THAN = ">";

    /**
     * Mayor o igual que: `a >= b`.
     */
    case GREATER_THAN_OR_EQUAL = ">=";
}
