<?php

declare(strict_types=1);

namespace DLCore\Core\Data\SQL;

use DLCore\Core\Enums\Equality;
use DLCore\Core\Enums\Nullity;
use DLCore\Core\Enums\Pattern;
use DLCore\Core\Enums\Relational;

/**
 * Proporciona una interfaz unificada para seleccionar operadores SQL.
 *
 * Encapsula un operador perteneciente a una de las familias Equality,
 * Nullity, Pattern o Relational, permitiendo utilizar un único tipo
 * en las interfaces de construcción de consultas SQL.
 *
 * Expone la representación SQL del operador seleccionado mediante
 * la propiedad $value.
 *
 * @since 3.0.0
 *
 * @package DLCore\Core\Data\SQL
 *
 * @license AGPL-3.0-or-later
 *
 * @author David E. Luna M. <info@dlunire.dev>
 * @copyright 2026 - DLUnire
 *
 * @property-read Equality|Nullity|Pattern|Relational $operator Operador SQL seleccionado.
 * @property-read string $value Representación SQL del operador seleccionado.
 */
final class Operator {

    /**
     * Representación SQL del operador seleccionado.
     *
     * @var string
     */
    public readonly string $value;

    /**
     * Construye una instancia con el operador SQL seleccionado.
     *
     * @param Equality|Nullity|Pattern|Relational $operator Operador SQL.
     */
    private function __construct(
        public readonly Equality | Nullity | Pattern | Relational $operator
    ) {
        $this->value = $operator->value;
    }

    /**
     * Crea una instancia de Operator.
     *
     * Si no se proporciona un operador, selecciona Equality::EQUAL (=).
     *
     * @param Equality|Nullity|Pattern|Relational $operator Operador SQL seleccionado.
     *
     * @return static Nueva instancia de Operator.
     */
    public static function new(Equality | Nullity | Pattern | Relational $operator = Equality::EQUAL): static {
        return new static(
            operator: $operator
        );
    }
}
