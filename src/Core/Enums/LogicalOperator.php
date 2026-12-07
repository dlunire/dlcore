<?php

declare(strict_types=1);

namespace DLCore\Core\Enums;

/**
 * Operadores lógicos SQL que enlazan condiciones dentro de una cláusula.
 *
 * El valor de cada caso es el literal SQL del operador, por lo que puede interpolarse en la consulta
 * mediante `$case->value`. Al ser un conjunto cerrado, impide que llegue a la consulta un
 * operador arbitrario:
 *
 * ```
 * LogicalOperator = {AND, OR}
 * ```
 *
 * @package DLCore\Core\Enums
 *
 * @version v1.0.0
 * @license AGPL-3.0-or-later
 * @author David E Luna M <info@dlunire.dev>
 * @copyright 2026 DLUnire
 *
 * @example
 * $query = "WHERE price > 10 {$operator->value} stock > 0";
 */
enum LogicalOperator: string {

    /**
     * Conjunción: la fila debe cumplir ambas condiciones: `a AND b`.
     */
    case AND = 'AND';

    /**
     * Disyunción: basta con que la fila cumpla una de las condiciones: `a OR b`.
     */
    case OR = 'OR';
}
