<?php

declare(strict_types=1);

namespace DLCore\Core\Enums;

/**
 * Operadores SQL para comprobar nulidad o valores booleanos.
 *
 * A diferencia de los demás operadores de comparación, **no reciben valor**:
 * la condición queda completa con la columna y el operador.
 *
 * ```
 * Nullity = { IS NULL, IS NOT NULL, IS TRUE, IS FALSE }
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
 * // Nulidad
 * $condition = "deleted_at {$operator->value}";
 * // deleted_at IS NULL
 *
 * // Booleanos (PostgreSQL, MySQL 8.0+)
 * $condition = "is_active {$operator->value}";
 * // is_active IS TRUE
 */
enum Nullity: string {

    /**
     * La columna es nula: `a IS NULL`.
     *
     * Equivalente a `a = NULL` en lógica de tres valores, pero `IS NULL`
     * es la forma estándar y portable.
     */
    case IS_NULL = 'IS NULL';

    /**
     * La columna no es nula: `a IS NOT NULL`.
     *
     * Forma estándar para comprobar ausencia de nulo.
     */
    case IS_NOT_NULL = 'IS NOT NULL';

    /**
     * La columna es `TRUE`: `a IS TRUE`.
     *
     * Útil para columnas booleanas donde se desea distinguir `TRUE`
     * de valores no nulos que no sean estrictamente verdaderos
     * (p.ej. enteros ≠ 0 en MySQL).
     *
     * Disponible en PostgreSQL, MySQL 8.0+, SQL Server, SQLite.
     */
    case IS_TRUE = 'IS TRUE';

    /**
     * La columna es `FALSE`: `a IS FALSE`.
     *
     * Complemento de `IS TRUE` para columnas booleanas.
     *
     * Disponible en PostgreSQL, MySQL 8.0+, SQL Server, SQLite.
     */
    case IS_FALSE = 'IS FALSE';
}
