<?php

declare(strict_types=1);

namespace DLCore\Core\Data\SQL;

use DLCore\Core\Enums\Equality;
use DLCore\Core\Enums\LogicalOperator;
use DLCore\Core\Enums\Nullity;
use DLCore\Core\Enums\Pattern;
use DLCore\Core\Enums\Relational;
use DLCore\Core\Errors\InvalidSQLFormatException;
use DLCore\Core\Interfaces\PredicateFactory;
use DLCore\Core\Validators\SQLIdentifierValidator;

/**
 * Representa una condición de comparación para la construcción de consultas SQL.
 *
 * Agrupa el campo, el operador de comparación, el valor y el operador lógico
 * en una única estructura tipada, permitiendo utilizar una representación
 * uniforme en los métodos de consulta del ORM.
 *
 * ```
 * Predicate = ( field, operator, value, logical_operator )
 * ```
 *
 * Cuando no se proporciona un operador de comparación, utiliza
 * `Operator::new()`, cuyo operador predeterminado es `Equality::EQUAL` (`=`).
 *
 * Cuando no se proporciona un operador lógico, utiliza `LogicalOperator::AND`.
 *
 * Los constructores con nombre (`equal()`, `greater_than()`, `like()`, `is_null()`…)
 * están documentados en {@see PredicateFactory}.
 *
 * @since 3.0.0
 *
 * @package DLCore\Core\Data\SQL
 *
 * @license AGPL-3.0-or-later
 *
 * @author David E. Luna M.
 * @copyright Copyright (c) 2026 DLUnire
 */
final class Predicate implements PredicateFactory {

    /**
     * Construye una instancia de Predicate.
     *
     * @param string          $field            Campo de consulta.
     * @param Operator        $operator         Operador de comparación.
     * @param string|null     $value            Valor de comparación. `null` solo para operadores de {@see Nullity}.
     * @param LogicalOperator $logical_operator Operador lógico de la condición.
     */
    private function __construct(
        public readonly string $field,
        public readonly Operator $operator,
        public readonly ?string $value,
        public readonly LogicalOperator $logical_operator
    ) {
    }

    /**
     * Crea una instancia de Predicate.
     *
     * Es el constructor general, pensado para cuando el operador no es un literal
     * (por ejemplo, llega en una variable). Para los casos habituales, use los
     * constructores con nombre de {@see PredicateFactory}.
     *
     * Si no se proporciona un operador de comparación, utiliza `Equality::EQUAL`.
     * Si no se proporciona un operador lógico, utiliza `LogicalOperator::AND`.
     *
     * @param string          $field            Campo de consulta.
     * @param string|null     $value            Valor de comparación. `null` solo para operadores de {@see Nullity}.
     * @param Operator|null   $operator         Operador de comparación opcional.
     * @param LogicalOperator $logical_operator Operador lógico de la condición.
     *
     * @return self Nueva instancia de Predicate.
     * 
     * @throws InvalidSQLFormatException
     */
    public static function new(
        string $field,
        ?string $value = null,
        ?Operator $operator = null,
        LogicalOperator $logical_operator = LogicalOperator::AND
    ): self {
        SQLIdentifierValidator::new($field)->validate(
            method_name: 'Predicate::new(...)'
        );

        return new self(
            field: $field,
            operator: $operator ?? Operator::new(),
            value: $value,
            logical_operator: $logical_operator
        );
    }

    /**
     * {@inheritDoc}
     */
    public static function equal(
        string $field,
        string $value,
        LogicalOperator $logical_operator = LogicalOperator::AND
    ): self {
        return self::new(
            field: $field,
            value: $value,
            logical_operator: $logical_operator
        );
    }

    /**
     * {@inheritDoc}
     */
    public static function not_equal(
        string $field,
        string $value,
        LogicalOperator $logical_operator = LogicalOperator::AND
    ): self {
        return self::new(
            field: $field,
            value: $value,
            operator: Operator::new(Equality::NOT_EQUAL),
            logical_operator: $logical_operator
        );
    }

    /**
     * {@inheritDoc}
     */
    public static function not_equal_bang(
        string $field,
        string $value,
        LogicalOperator $logical_operator = LogicalOperator::AND
    ): self {
        return self::new(
            field: $field,
            value: $value,
            operator: Operator::new(Equality::NOT_EQUAL_BANG),
            logical_operator: $logical_operator
        );
    }

    /**
     * {@inheritDoc}
     */
    public static function null_safe_equal(
        string $field,
        string $value,
        LogicalOperator $logical_operator = LogicalOperator::AND
    ): self {
        return self::new(
            field: $field,
            value: $value,
            operator: Operator::new(Equality::NULL_SAFE_EQUAL),
            logical_operator: $logical_operator
        );
    }

    /**
     * {@inheritDoc}
     */
    public static function less_than(
        string $field,
        string $value,
        LogicalOperator $logical_operator = LogicalOperator::AND
    ): self {
        return self::new(
            field: $field,
            value: $value,
            operator: Operator::new(Relational::LESS_THAN),
            logical_operator: $logical_operator
        );
    }

    /**
     * {@inheritDoc}
     */
    public static function less_than_or_equal(
        string $field,
        string $value,
        LogicalOperator $logical_operator = LogicalOperator::AND
    ): self {
        return self::new(
            field: $field,
            value: $value,
            operator: Operator::new(Relational::LESS_THAN_OR_EQUAL),
            logical_operator: $logical_operator
        );
    }

    /**
     * {@inheritDoc}
     */
    public static function greater_than(
        string $field,
        string $value,
        LogicalOperator $logical_operator = LogicalOperator::AND
    ): self {
        return self::new(
            field: $field,
            value: $value,
            operator: Operator::new(Relational::GREATER_THAN),
            logical_operator: $logical_operator
        );
    }

    /**
     * {@inheritDoc}
     */
    public static function greater_than_or_equal(
        string $field,
        string $value,
        LogicalOperator $logical_operator = LogicalOperator::AND
    ): self {
        return self::new(
            field: $field,
            value: $value,
            operator: Operator::new(Relational::GREATER_THAN_OR_EQUAL),
            logical_operator: $logical_operator
        );
    }

    /**
     * {@inheritDoc}
     */
    public static function like(
        string $field,
        string $value,
        LogicalOperator $logical_operator = LogicalOperator::AND
    ): self {
        return self::new(
            field: $field,
            value: $value,
            operator: Operator::new(Pattern::LIKE),
            logical_operator: $logical_operator
        );
    }

    /**
     * {@inheritDoc}
     */
    public static function not_like(
        string $field,
        string $value,
        LogicalOperator $logical_operator = LogicalOperator::AND
    ): self {
        return self::new(
            field: $field,
            value: $value,
            operator: Operator::new(Pattern::NOT_LIKE),
            logical_operator: $logical_operator
        );
    }

    /**
     * {@inheritDoc}
     */
    public static function regexp(
        string $field,
        string $value,
        LogicalOperator $logical_operator = LogicalOperator::AND
    ): self {
        return self::new(
            field: $field,
            value: $value,
            operator: Operator::new(Pattern::REGEXP),
            logical_operator: $logical_operator
        );
    }

    /**
     * {@inheritDoc}
     */
    public static function not_regexp(
        string $field,
        string $value,
        LogicalOperator $logical_operator = LogicalOperator::AND
    ): self {
        return self::new(
            field: $field,
            value: $value,
            operator: Operator::new(Pattern::NOT_REGEXP),
            logical_operator: $logical_operator
        );
    }

    /**
     * {@inheritDoc}
     */
    public static function is_null(
        string $field,
        LogicalOperator $logical_operator = LogicalOperator::AND
    ): self {
        return self::new(
            field: $field,
            operator: Operator::new(Nullity::IS_NULL),
            logical_operator: $logical_operator
        );
    }

    /**
     * {@inheritDoc}
     */
    public static function is_not_null(
        string $field,
        LogicalOperator $logical_operator = LogicalOperator::AND
    ): self {
        return self::new(
            field: $field,
            operator: Operator::new(Nullity::IS_NOT_NULL),
            logical_operator: $logical_operator
        );
    }
}
