<?php

declare(strict_types=1);

namespace DLCore\Core\Interfaces;

use DLCore\Core\Data\SQL\Predicate;
use DLCore\Core\Enums\LogicalOperator;

/**
 * Contrato de los constructores con nombre de {@see Predicate}.
 *
 * Cada método crea un `Predicate` con un operador de comparación fijo, de modo que
 * el programador no tenga que construir el operador a mano:
 *
 * ```
 * Predicate::greater_than(field, value)
 *     ≡  Predicate::new(field, value, Operator::new(Relational::GREATER_THAN))
 * ```
 *
 * Los operadores se agrupan en cuatro familias, cada una con su enum:
 *
 * ```
 * Equality   = { =, <>, !=, <=> }              →  equal, not_equal, not_equal_bang, null_safe_equal
 * Relational = { <, <=, >, >= }                →  less_than, less_than_or_equal, greater_than, greater_than_or_equal
 * Pattern    = { LIKE, NOT LIKE, REGEXP, NOT REGEXP }  →  like, not_like, regexp, not_regexp
 * Nullity    = { IS NULL, IS NOT NULL }        →  is_null, is_not_null
 * ```
 *
 * Reglas comunes a todos los métodos:
 *
 * ```
 * value    → se envía como parámetro preparado (:key); nunca se interpola en la consulta
 * field    → debe ser un identificador SQL válido                 <pendiente>
 * Nullity  → no recibe value (la condición queda completa con el campo y el operador)
 * ```
 *
 * @package DLCore\Core\Interfaces
 *
 * @since 3.0.0
 * @license AGPL-3.0-or-later
 *
 * @example
 * Products::where(Predicate::greater_than(
 *     field: 'price',
 *     value: '100'
 * ))->first();
 */
interface PredicateFactory {

    /**
     * Crea una condición de igualdad: `field = value`.
     *
     * Es el operador por defecto de {@see Predicate::new()}.
     *
     * @param string          $field            Campo de consulta.
     * @param string          $value            Valor de comparación.
     * @param LogicalOperator $logical_operator Operador lógico que une esta condición con las anteriores.
     *                                          Por defecto es `LogicalOperator::AND`.
     *
     * @return Predicate Condición lista para pasarla a `where()`, `having()` o `where_in()`.
     */
    public static function equal(
        string $field,
        string $value,
        LogicalOperator $logical_operator = LogicalOperator::AND
    ): Predicate;

    /**
     * Crea una condición de desigualdad, forma estándar de SQL: `field <> value`.
     *
     * @param string          $field            Campo de consulta.
     * @param string          $value            Valor de comparación.
     * @param LogicalOperator $logical_operator Operador lógico. Por defecto es `LogicalOperator::AND`.
     *
     * @return Predicate Condición lista para usarse en una consulta.
     */
    public static function not_equal(
        string $field,
        string $value,
        LogicalOperator $logical_operator = LogicalOperator::AND
    ): Predicate;

    /**
     * Crea una condición de desigualdad, forma alternativa: `field != value`.
     *
     * Equivale a {@see PredicateFactory::not_equal()}.
     *
     * @param string          $field            Campo de consulta.
     * @param string          $value            Valor de comparación.
     * @param LogicalOperator $logical_operator Operador lógico. Por defecto es `LogicalOperator::AND`.
     *
     * @return Predicate Condición lista para usarse en una consulta.
     */
    public static function not_equal_bang(
        string $field,
        string $value,
        LogicalOperator $logical_operator = LogicalOperator::AND
    ): Predicate;

    /**
     * Crea una condición de igualdad segura frente a `NULL`: `field <=> value`.
     *
     * Se comporta como `=`, pero `NULL <=> NULL` es verdadero y nunca devuelve `NULL`.
     *
     * Solo está disponible en MySQL y MariaDB.
     *
     * @param string          $field            Campo de consulta.
     * @param string          $value            Valor de comparación.
     * @param LogicalOperator $logical_operator Operador lógico. Por defecto es `LogicalOperator::AND`.
     *
     * @return Predicate Condición lista para usarse en una consulta.
     */
    public static function null_safe_equal(
        string $field,
        string $value,
        LogicalOperator $logical_operator = LogicalOperator::AND
    ): Predicate;

    /**
     * Crea una condición «menor que»: `field < value`.
     *
     * @param string          $field            Campo de consulta.
     * @param string          $value            Valor de comparación.
     * @param LogicalOperator $logical_operator Operador lógico. Por defecto es `LogicalOperator::AND`.
     *
     * @return Predicate Condición lista para usarse en una consulta.
     */
    public static function less_than(
        string $field,
        string $value,
        LogicalOperator $logical_operator = LogicalOperator::AND
    ): Predicate;

    /**
     * Crea una condición «menor o igual que»: `field <= value`.
     *
     * @param string          $field            Campo de consulta.
     * @param string          $value            Valor de comparación.
     * @param LogicalOperator $logical_operator Operador lógico. Por defecto es `LogicalOperator::AND`.
     *
     * @return Predicate Condición lista para usarse en una consulta.
     */
    public static function less_than_or_equal(
        string $field,
        string $value,
        LogicalOperator $logical_operator = LogicalOperator::AND
    ): Predicate;

    /**
     * Crea una condición «mayor que»: `field > value`.
     *
     * @param string          $field            Campo de consulta.
     * @param string          $value            Valor de comparación.
     * @param LogicalOperator $logical_operator Operador lógico. Por defecto es `LogicalOperator::AND`.
     *
     * @return Predicate Condición lista para usarse en una consulta.
     */
    public static function greater_than(
        string $field,
        string $value,
        LogicalOperator $logical_operator = LogicalOperator::AND
    ): Predicate;

    /**
     * Crea una condición «mayor o igual que»: `field >= value`.
     *
     * @param string          $field            Campo de consulta.
     * @param string          $value            Valor de comparación.
     * @param LogicalOperator $logical_operator Operador lógico. Por defecto es `LogicalOperator::AND`.
     *
     * @return Predicate Condición lista para usarse en una consulta.
     */
    public static function greater_than_or_equal(
        string $field,
        string $value,
        LogicalOperator $logical_operator = LogicalOperator::AND
    ): Predicate;

    /**
     * Crea una condición de coincidencia con un patrón: `field LIKE value`.
     *
     * Los comodines `%` (cualquier cadena) y `_` (un carácter) van dentro del valor.
     *
     * @param string          $field            Campo de consulta.
     * @param string          $value            Patrón de comparación, por ejemplo `'Tec%'`.
     * @param LogicalOperator $logical_operator Operador lógico. Por defecto es `LogicalOperator::AND`.
     *
     * @return Predicate Condición lista para usarse en una consulta.
     */
    public static function like(
        string $field,
        string $value,
        LogicalOperator $logical_operator = LogicalOperator::AND
    ): Predicate;

    /**
     * Crea una condición de no coincidencia con un patrón: `field NOT LIKE value`.
     *
     * @param string          $field            Campo de consulta.
     * @param string          $value            Patrón de comparación.
     * @param LogicalOperator $logical_operator Operador lógico. Por defecto es `LogicalOperator::AND`.
     *
     * @return Predicate Condición lista para usarse en una consulta.
     */
    public static function not_like(
        string $field,
        string $value,
        LogicalOperator $logical_operator = LogicalOperator::AND
    ): Predicate;

    /**
     * Crea una condición de coincidencia con una expresión regular: `field REGEXP value`.
     *
     * Solo está disponible en MySQL y MariaDB.
     *
     * @param string          $field            Campo de consulta.
     * @param string          $value            Expresión regular.
     * @param LogicalOperator $logical_operator Operador lógico. Por defecto es `LogicalOperator::AND`.
     *
     * @return Predicate Condición lista para usarse en una consulta.
     */
    public static function regexp(
        string $field,
        string $value,
        LogicalOperator $logical_operator = LogicalOperator::AND
    ): Predicate;

    /**
     * Crea una condición de no coincidencia con una expresión regular: `field NOT REGEXP value`.
     *
     * Solo está disponible en MySQL y MariaDB.
     *
     * @param string          $field            Campo de consulta.
     * @param string          $value            Expresión regular.
     * @param LogicalOperator $logical_operator Operador lógico. Por defecto es `LogicalOperator::AND`.
     *
     * @return Predicate Condición lista para usarse en una consulta.
     */
    public static function not_regexp(
        string $field,
        string $value,
        LogicalOperator $logical_operator = LogicalOperator::AND
    ): Predicate;

    /**
     * Crea una condición de valor nulo: `field IS NULL`.
     *
     * No recibe valor: la condición queda completa con el campo y el operador.
     *
     * @param string          $field            Campo de consulta.
     * @param LogicalOperator $logical_operator Operador lógico. Por defecto es `LogicalOperator::AND`.
     *
     * @return Predicate Condición lista para usarse en una consulta.
     */
    public static function is_null(
        string $field,
        LogicalOperator $logical_operator = LogicalOperator::AND
    ): Predicate;

    /**
     * Crea una condición de valor no nulo: `field IS NOT NULL`.
     *
     * No recibe valor: la condición queda completa con el campo y el operador.
     *
     * @param string          $field            Campo de consulta.
     * @param LogicalOperator $logical_operator Operador lógico. Por defecto es `LogicalOperator::AND`.
     *
     * @return Predicate Condición lista para usarse en una consulta.
     */
    public static function is_not_null(
        string $field,
        LogicalOperator $logical_operator = LogicalOperator::AND
    ): Predicate;
}
