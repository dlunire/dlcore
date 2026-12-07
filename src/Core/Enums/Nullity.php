<?php

declare(strict_types=1);

namespace DLCore\Core\Enums;

/**
 * Operadores SQL para comprobar si una columna es o no `NULL`.
 *
 * A diferencia de los demás operadores de comparación, estos **no reciben
 * valor**: la condición queda completa con la columna y el operador.
 *
 * ```
 * Nullity = { IS NULL, IS NOT NULL }
 * ```
 *
 * @package DLCore\Core\Enums
 *
 * @version v1.0.0
 * @author David E Luna M <info@dlunire.dev>
 * @copyright 2026 DLUnire
 * @since 3.0.0
 * @license AGPL-3.0-or-later
 *
 * @example
 * $condition = "deleted_at {$operator->value}";
 * // deleted_at IS NULL
 */
enum Nullity: string {

    /**
     * La columna es nulo: `a IS NULL`.
     */
    case IS_NULL = 'IS NULL';

    /**
     * La columna no es nulo: `a IS NOT NULL`.
     */
    case IS_NOT_NULL = 'IS NOT NULL';
}
