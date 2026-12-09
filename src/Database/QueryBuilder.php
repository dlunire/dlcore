<?php

/**
 * DLUnire
 * Copyright (C) 2026 David E Luna M
 *
 * Operando bajo el establecimiento de comercio "DLUnire",
 * NIT 700551569-1, matrícula mercantil Nº 10007069
 * (matrícula mercantil personal Nº 10007068).
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public
 * License along with this program. If not, see
 * <https://www.gnu.org/licenses/>.
 */

namespace DLCore\Database;

use DLCore\Config\DLConfig;
use DLCore\Core\Data\DTO\ValueRange;
use DLCore\Core\Data\SQL\Paginate;
use DLCore\Core\Data\SQL\Predicate;
use DLCore\Core\Enums\LogicalOperator;
use DLCore\Core\Errors\InvalidSQLFormatException;
use DLCore\Core\Validators\SQLIdentifierValidator;
use Exception;
use InvalidArgumentException;

/**
 * Ayuda a validar las entradas del usuario.
 * 
 * @package DLCore\Database
 * 
 * @author David E Luna M <info@dlunire.dev>
 * @copyright 2023 David E Luna M
 * @license AGPL-3.0 license
 */
trait QueryBuilder {

    use DBProperties, DLConfig;

    /**
     * Establece el límite o rango de registros a devolver.
     *
     * @param integer $start Indica la cantidad de registros a mostrar si es la única con valor, de lo contrario, indica
     * desde dónde empezar.
     * @param integer|null $rows Opcional. Indica la cantidad de registros a mostrar.
     * @return static
     */
    public function limit(int $start, ?int $rows = null): static {
        if ($start < 0) {
            return $this;
        }

        $this->limit = $start;

        $is_range = $start >= 0 && ($rows !== null && $rows >= 0);

        $this->limit = $is_range
            ? "{$start}, {$rows}"
            : $start;

        return $this;
    }

    /**
     * Devuelve una lista de registros por página
     *
     * @param integer $page Página
     * @param integer $rows Registro por página
     * @param array<string,mixed> $param Parámetros de la consulta
     * @return Paginate
     */
    public function paginate(int $page, int $rows, array $param = []): Paginate {

        if ($page < 1) {
            $page = 1;
        }

        if ($rows < 1) {
            $rows = 10;
        }


        $this->load_table();

        /**
         * Identifica la cantidad de registros existentes.
         * 
         * @var array|integer $quantity
         */
        $quantity = 1;
        $data_quantity = $this->count();
        $quantity = $data_quantity['count'] ?? 0;

        /**
         * Cantidad de registro de comienzo.
         * 
         * @var int
         */
        $start = $rows * ($page - 1);

        /**
         * Número de paginas calculadas en función de la cantidad registros en la tabla
         * divida por la cantidad de registros por página (`$rows`).
         * 
         * @var integer
         */
        $pages = ceil($quantity / $rows);

        /**
         * Registro de la consulta.
         * 
         * @var array
         */
        $register = [];

        if ($quantity < 1) {
            return Paginate::new();
        }

        if (\count($register) < 1) {
            $register = $this->limit($start, $rows)->{'get'}($param);
        }

        if ($quantity <= 0) {
            $pages = 1;
            $rows = 1;
            $page = 1;
        }

        return Paginate::new(
            pages: $pages,
            page: $page,
            rows: $rows,
            total: $quantity,
            pagination: "{$page} de {$pages}",
            register: $register
        );
    }

    /**
     * Establece las columnas utilizadas para agrupar los resultados de una consulta SQL.
     *
     * Valida los identificadores recibidos, asociando los posibles errores al método
     * de origen, y construye la cláusula GROUP BY mediante una lista de columnas
     * separadas por comas.
     *
     * @param string ...$columns_name Nombres de las columnas por las que se agruparán
     *                                los resultados.
     *
     * @return static Instancia actual para permitir el encadenamiento de métodos.
     */
    public function group_by(string ...$columns_name): static {
        foreach ($columns_name as $field) {
            SQLIdentifierValidator::new(identifier: $field)->validate(
                method_name: 'QueryBuilder::group_by(..)'
            );
        }

        /**
         * Cadena de columna por la cual se va a agrupar la consulta
         * 
         * @var string $columns
         */
        $columns = join(
            separator: ", ",
            array: $columns_name
        );

        $this->group_by = " GROUP BY {$columns}";

        return $this;
    }

    /**
     * Establece la consulta SQL a ejecutar
     *
     * @param string $query Consulta SQL
     * @return void
     */
    protected function set_query(string $query): void {
        $this->query = $query;
    }

    /**
     * Establece una condición para seleccionar los registros cuyo campo tenga un valor NULL.
     *
     * Valida el identificador recibido, asociando los posibles errores al método de origen,
     * y construye la cláusula WHERE mediante el operador IS NULL.
     *
     * @param string $field Nombre del campo o columna cuyo valor se evaluará.
     *
     * @return static Instancia actual para permitir el encadenamiento de métodos.
     *
     * @throws InvalidArgumentException Si el identificador del campo no es válido.
     */
    public function field_is_null(string $field): static {
        /** @var non-empty-string $analized_field */
        $analized_field = SQLIdentifierValidator::new($field)->validate(
            method_name: 'QueryBuilder::field_is_null(...)'
        )->get_identifier();

        $this->filter = "WHERE {$analized_field} IS NULL";

        return $this;
    }

    /**
     * Agrega una condición IN a la consulta SQL.
     *
     * Permite filtrar los resultados según un conjunto de valores asociados a un campo
     * específico. El identificador del campo se valida antes de construir la condición.
     *
     * Si existen condiciones previas, la nueva condición se incorpora utilizando el operador
     * lógico indicado: AND u OR. En caso contrario, se establece como la primera condición
     * de la consulta.
     *
     * Los valores se procesan mediante get_string_values(), que genera la representación necesaria
     * para incorporarlos a la cláusula IN.
     *
     * Ejemplo de uso:
     * ```php
     * $query_builder->where_in('campo', ['valor1', 'valor2', 'valor3']);
     *
     * // Combinar con las condiciones anteriores mediante OR:
     * $query_builder->where_in(
     *     'campo',
     *     ['valor1', 'valor2'],
     *     LogicalOperator::OR
     * );
     * ```
     *
     * Generará una cláusula SQL similar a:
     * ```sql
     * WHERE campo IN (...)
     *
     * -- Con condiciones previas y LogicalOperator::OR:
     * WHERE ... OR campo IN (...)
     * ```
     *
     * @param string          $field   Nombre del campo sobre el que se aplicará la condición.
     * @param array           $values  Valores que se utilizarán en la cláusula IN.
     * @param LogicalOperator $logical Operador lógico para combinar la condición con las anteriores.
     *                                 Por defecto, LogicalOperator::AND.
     *
     * @return static Instancia actual para permitir el encadenamiento de métodos.
     *
     * @since v0.1.63 Se modificó la firma para recibir un array de valores en lugar de
     *                parámetros individuales y se incorporó el operador lógico como
     *                tercer parámetro.
     *
     * @throws InvalidSQLFormatException Si los valores proporcionados no cumplen el formato SQL esperado.
     */
    public function where_in(string $field, array $values, LogicalOperator $logical = LogicalOperator::AND): static {
        SQLIdentifierValidator::new($field)->validate(
            method_name: 'QueryBuilder::where_in(...)'
        );

        $string_values = $this->get_string_values($field, ...$values);

        /** @var string $condition */
        $condition = "{$field} IN ({$string_values})";

        if (\count($this->conditions) > 0) {
            $condition = "{$logical->value} {$condition}";
        }

        $this->conditions[] = $condition;
        $this->filter = "WHERE " . join(separator: " ", array: $this->conditions);

        return $this;
    }

    /**
     * Establece una condición `BETWEEN` para un campo dentro de un rango de valores.
     * 
     * Este método agrega una cláusula `BETWEEN` a la consulta, permitiendo filtrar registros 
     * cuyos valores estén dentro del rango definido por `$range`. Los valores se asignan como 
     * parámetros nombrados para garantizar seguridad y evitar inyección SQL.
     * 
     * ### Funcionamiento:
     * - Se generan nombres únicos para los parámetros (`from_X` y `to_X`).
     * - Se establecen los valores del rango en los parámetros de la consulta.
     * - Se aplica el formato correcto al nombre del campo según el motor de base de datos.
     * - Se añade la condición a la cláusula `WHERE`, respetando la lógica establecida.
     * 
     * @param string $field Requerido. Nombre del campo sobre el cual se aplicará la condición.
     * @param ValueRange $range Requerido. Objeto que representa el rango de valores.
     * @param LogicalOperator $logical Operador lógico opcional (`LogcalOperator::AND` por defecto).
     *                        Permite combinar con otras condiciones existentes.
     * 
     * @return static Retorna la instancia actual para permitir encadenamiento de métodos.
     * 
     * @throws InvalidSQLFormatException Si el campo `$field` contiene bytes inválidos.
     */
    public function between(
        string $field,
        ValueRange $range,
        LogicalOperator $logical = LogicalOperator::AND
    ): static {
        $field = SQLIdentifierValidator::new(identifier: $field)->validate(
            method_name: 'QueryBuilder::between(...)'
        )->get_identifier();

        static $quantity = 0;
        ++$quantity;

        /** @var string $from_name Nombre del parámetro para el valor inicial del rango */
        $from_name = "from_{$quantity}";

        /** @var string $to_name Nombre del parámetro para el valor final del rango */
        $to_name = "to_{$quantity}";

        $this->set_params(
            key: $from_name,
            value: $range->from
        );

        $this->set_params(
            key: $to_name,
            value: $range->to
        );

        $field = $this->get_field(field: $field);

        /** @var string $condition Condición BETWEEN generada */
        $condition = "{$field} BETWEEN :{$from_name} AND :{$to_name}";

        if (\count($this->conditions) > 0) {
            $condition = "{$logical->value} {$condition}";
        }

        $this->conditions[] = $condition;
        $this->filter = "WHERE " . join(
            separator: " ",
            array: $this->conditions
        );

        return $this;
    }


    /**
     * Convierte una lista de valores en una cadena separada por comas y entrecomillada.
     *
     * Este método toma una lista de valores y los formatea como una cadena de texto
     * en la que cada valor está encerrado entre comillas simples, separados por comas.
     *
     * Ejemplo de uso:
     * ```php
     * $result = $this->get_string_values('valor1', 'valor2', 'valor3');
     * // Resultado: "'valor1', 'valor2', 'valor3'"
     * ```
     *
     * @param non-empty-string ...$values Una lista de valores a formatear.
     * @return string Una cadena de texto con los valores formateados para su uso en consultas SQL.
     */
    private function get_string_values(string $field = 'field', string ...$values): string {
        /** @var non-empty-string[] $fragments */
        $fragments = [];

        /** @var int $index */
        $index = 0;

        foreach ($values as $value) {
            ++$index;

            /** @var string $key */
            $key = ":in_{$field}{$index}";
            $fragments[] = $key;

            $this->param[$key] = $value;
        }

        return \join(
            separator: ", ",
            array: $fragments
        );
    }

    /**
     * Construye y almacena una expresión condicional a partir de un predicado.
     *
     * Obtiene la clave del parámetro asociado al predicado y construye la expresión utilizando
     * el campo y el operador definidos. Si existen condiciones previas, incorpora el operador
     * lógico correspondiente antes de agregar la nueva expresión.
     *
     * Las condiciones se almacenan directamente en el array recibido por referencia.
     *
     * @param array     $conditions Colección de expresiones condicionales almacenadas.
     * @param Predicate $predicate  Predicado que define el campo, operador, valor y operador
     *                              lógico de la condición.
     *
     * @return void
     */
    protected function set_conditions(array &$conditions, Predicate $predicate) {

        /** @var non-empty-string|null $key */
        $key = $this->get_param_key(
            predicate: $predicate
        );

        /** @var string $condition */
        $condition = $key
            ? "{$predicate->field} {$predicate->operator->value} {$key}"
            : "{$predicate->field} {$predicate->operator->value}";

        if (\count($conditions) > 0) {
            $condition = "{$predicate->logical_operator->value} {$condition}";
        }

        $conditions[] = $condition;
    }

    /**
     * Genera y registra una clave de parámetro asociada a un predicado.
     *
     * Mantiene un contador incremental por nombre de campo para generar claves diferenciadas,
     * evitando reutilizar la misma clave cuando un campo aparece en varias condiciones.
     *
     * La clave generada se utiliza para registrar el operador y el valor del predicado mediante
     * set_param_key().
     *
     * @param Predicate $predicate Predicado del que se obtendrán el campo, el operador y el
     *                             valor asociados al parámetro.
     *
     * @return string Clave del parámetro generado.
     */
    private function get_param_key(Predicate $predicate): ?string {
        static $counters = [];

        if (!isset($counters[$predicate->field])) {
            $counters[$predicate->field] = 0;
        }

        ++$counters[$predicate->field];

        /** @var string $key */
        $key = ":{$predicate->field}" . $counters[$predicate->field];

        $this->set_param_key(
            key: $key,
            operator: $predicate->operator->value,
            value: $predicate->value
        );

        return $key;
    }


    /**
     * Establece la clave del parámetro de la consulta parametrizada.
     *
     * @param string $key Clave del parámetro
     * @param string $operator Operador
     * @param string|null $value Valor que se utilizar para ser consultado
     * @return void 
     */
    protected function set_param_key(string $key, string $operator, ?string $value = null): void {
        $this->param[$key] = $value !== null
            ? \trim($value)
            : \trim($operator);
    }

    /**
     * Asigna un valor a un parámetro de la consulta parametrizada.
     *
     * Este método agrega un par clave-valor al array de parámetros utilizado en consultas parametrizadas.
     * La clave se formatea automáticamente anteponiendo dos puntos (':') para cumplir con la sintaxis SQL de parámetros.
     *
     * Ejemplo de uso:
     * ```php
     * $db->set_params('id', '10');
     * // Esto asigna el valor '10' al parámetro :id en la consulta.
     * ```
     *
     * @param string $key Nombre del parámetro sin el prefijo ':'.
     * @param string $value Valor asignado al parámetro.
     * @return static Retorna la instancia actual de DB para permitir el encadenamiento de métodos.
     */
    public function set_params(string $key, string $value): static {
        $this->set_param_key(
            key: ":{$key}",
            operator: $value
        );

        return $this;
    }


    /**
     * Devuelve el operador normalizado.
     *
     * @param string $operator Operador a ser procesado.
     * @return string Operador en su forma estándar.
     */
    protected function get_operator(string $operator): string {
        $operator = strtoupper(trim($operator));

        return match ($operator) {
            "IS NULL", "IS NOT NULL" => $operator,
            default => $operator
        };
    }

    /**
     * Valida si se trata de un operador de nulidad
     *
     * @param string $operator Operador a verificar
     * @return boolean
     */
    protected function is_null_operator(string $operator): bool {
        /** @var string[] $null_operators */
        $null_operators = ["IS NULL", "IS NOT NULL", "IS TRUE", "IS FALSE"];

        return \in_array($operator, $null_operators, true);
    }

    /**
     * Carga el nombre de la tabla a partir de una consulta SQL.
     *
     * Este método analiza la consulta almacenada en la propiedad `$this->query` para extraer el alias
     * de la tabla. Inicialmente, intenta capturar el alias utilizando una subconsulta encerrada en 
     * paréntesis con la cláusula `as`. Si no se encuentra dicha coincidencia, se intenta extraer el 
     * nombre de la tabla utilizando la cláusula `FROM`.
     *
     * Si la propiedad `$this->table` ya contiene un valor o si la consulta está vacía, el método termina sin acción.
     *
     * @return void
     */
    protected function load_table(): void {
        $this->table = $this->extract_table($this->query);
    }

    /**
     * Obtiene el nombre de la tabla asociada a la consulta SQL o asigna un alias temporal.
     *
     * Si la propiedad `table` no es una cadena válida, se devuelve la consulta SQL proporcionada
     * envuelta en paréntesis con un alias único `current_tableN`, donde `N` es un contador incremental.
     * En caso contrario, se retorna el nombre de la tabla almacenado en la propiedad `table`.
     *
     * @param string|null $query La consulta SQL a evaluar si no hay una tabla definida.
     * @return string El nombre de la tabla o un alias temporal único si no está definido.
     */
    public function extract_table(?string $query = null): string {
        static $count = 0;

        $table = $this->table;

        if (\is_string($table)) {
            $table = trim($table);
        }

        if (\is_string($table) && \preg_match("/^SELECT/i", $table)) {
            $table = "({$table}) AS current_table_" . ++$count;
        }

        return \is_string($table)
            ? $table
            : "($query) AS current_table_{$count}";
    }


    /**
     * Restablece el estado interno de la clase DB.
     *
     * Reinicializa todas las propiedades de la clase a sus valores por defecto,
     * asegurando que las consultas previas no afecten futuras operaciones.
     * Se utiliza después de ejecutar una consulta para evitar efectos colaterales.
     *
     * @return void
     */
    protected function clean(): void {
        $this->update = "";
        $this->delete = "";
        $this->insert = "";

        // Restablece las propiedades de la consulta
        $this->select = "*";
        $this->filter = "";
        $this->query = "";
        $this->custom = false;
        $this->param = [];
        $this->options = "";
        $this->queryLast = "";
        $this->column = "";
        $this->orderDirection = "ASC";
        $this->order_by = "";
        $this->limit = -1;
        $this->allow_unlimited = false;
        $this->customized = false;
        $this->conditions = [];
        $this->operation = null;
        $this->fields = [];
    }

    /**
     * Carga la operación SQL actual o establece un valor por defecto.
     *
     * Si la operación SQL aún no ha sido definida, se asigna `self::SELECT` como valor predeterminado.
     * Este método no retorna ningún valor, solo asegura que la propiedad `$operation` tenga un valor válido.
     */
    protected function load_operation(): void {
        /** @var string|null $operation */
        $operation = $this->operation;

        if (is_null($operation)) {
            $this->operation = self::SELECT;
        }
    }

    /**
     * Establece la operación SQL para la consulta actual.
     *
     * Este método define la operación SQL que se ejecutará (SELECT, INSERT, UPDATE, DELETE, etc.).
     * Una vez que la operación ha sido establecida, no puede modificarse nuevamente en la misma instancia,
     * y cualquier intento de hacerlo generará una excepción.
     *
     * @param string $operation La operación SQL a establecer. Por defecto, se asigna `self::SELECT`.
     * 
     * @throws Exception Si la operación ya ha sido definida previamente.
     * 
     * @return void
     */
    protected function set_operation(string $operation = self::SELECT): void {

        if ($this->operation !== null) {
            throw new Exception("No se puede modificar la operación una vez establecida.", 500);
        }

        $this->operation = $operation;
    }


    /**
     * Obtiene la operación SQL actual.
     *
     * Retorna la operación SQL establecida por el usuario (SELECT, UPDATE, DELETE, etc.).
     * Si no se ha definido ninguna operación, asigna y devuelve `self::SELECT` como valor por defecto.
     *
     * @return string La operación SQL actual o `self::SELECT` si no se ha especificado ninguna.
     */
    protected function get_operation(): string {
        return $this->operation ??= self::SELECT;
    }


    /**
     * Verifica si la operación actual es una consulta SELECT.
     *
     * @return bool Retorna `true` si la operación es `SELECT`, de lo contrario, `false`.
     */
    protected function is_select(): bool {
        return $this->operation == self::SELECT;
    }

    /**
     * Verifica si la operación actual es una actualización (UPDATE).
     *
     * @return bool Retorna `true` si la operación es `UPDATE`, de lo contrario, `false`.
     */
    protected function is_update(): bool {
        return $this->operation == self::UPDATE;
    }

    /**
     * Verifica si la operación actual es una eliminación (DELETE).
     *
     * @return bool Retorna `true` si la operación es `DELETE`, de lo contrario, `false`.
     */
    protected function is_delete(): bool {
        return $this->operation == self::DELETE;
    }

    /**
     * Verifica si la operación actual es una inserción (INSERT).
     *
     * @return bool Retorna `true` si la operación es `INSERT`, de lo contrario, `false`.
     */
    protected function is_insert(): bool {
        return $this->operation == self::INSERT;
    }

    /**
     * Condiciones de la consulta
     *
     * @var array<int, string> $conditions
     */
    public array $conditions = [];

    protected function __construct(string $timezone = '+00:00') {
        $this->pdo = $this->get_pdo($timezone);
        $this->clean();
    }

    /**
     * Establece si la consulta actual debe mostrar las tablas de la base de datos.
     *
     * @param bool $show Indica si se debe activar la visualización de tablas. Por defecto, es `false`.
     * @return void
     */
    public function set_show_tables(bool $show = true): void {
        $this->show_tables = $show;
    }
}
