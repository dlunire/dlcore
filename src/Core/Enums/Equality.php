<?php

declare(strict_types=1);

namespace DLCore\Core\Enums;

/**
 * Operadores de igualdad SQL para comparar una columna con un valor.
 *
 * El valor de cada caso es el literal SQL del operador, por lo que puede interpolarse en la
 * consultamediante `$case->value`. Al ser un conjunto cerrado, impide que llegue a la consulta un
 * operador arbitrario:
 *
 * ```
 * Equality = { =, <>, !=, <=> }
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
enum Equality: string {

    /**
     * Igual a: `a = b`.
     */
    case EQUAL = "=";

    /**
     * Distinto de, forma estándar de SQL: `a <> b`.
     */
    case NOT_EQUAL = "<>";

    /**
     * Distinto de, forma alternativa: `a != b`. Equivale a `<>`.
     */
    case NOT_EQUAL_BANK = "!=";

    /**
     * Igual a, seguro frente a `NULL`: `a <=> b`.
     *
     * Se comporta como `=`, pero `NULL <=> NULL` es verdadero y
     * `valor <=> NULL` es falso (nunca devuelve `NULL`).
     *
     * Solo está disponible en MySQL y MariaDB.
     */
    case NULL_SAFE_EQUAL = "<=>";
}
