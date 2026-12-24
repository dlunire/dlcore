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

use DLCore\Config\Credentials;
use DLCore\Core\Data\SQL\Paginate;
use DLCore\Core\Data\SQL\Predicate;
use DLCore\Core\Enums\AggregateExtreme;
use DLCore\Core\Errors\InvalidSQLFormatException;
use DLCore\Core\Interfaces\SymbolTable;
use DLCore\Core\Validators\SQLIdentifierValidator;
use Error;
use Exception;
use LogicException;
use PDO;
use PDOException;

/**
 * Esta clase se está reescribiendo...
 */

/**
 * Permite el acceso a la base de datos definidas en las variables
 * de entorno.
 * 
 * @package DLCore\Database
 * 
 * @author David E Luna M <info@dlunire.dev>
 * @license AGPL-3.0 license
 */

final class DB implements SymbolTable {
    use QueryBuilder;

    /**
     * Tope de seguridad de `get()` cuando no hay `limit()` explícito.
     * Evita materializar tablas enormes en memoria (p. ej. miles de millones de filas).
     * Use `all()` solo de forma consciente si realmente necesita el conjunto completo.
     */
    public const int DEFAULT_GET_LIMIT = 1000;

    /**
     * Devuelve la instancia de la clas DB
     *
     * @var self|null
     */
    private static ?self $instance = NULL;

    /**
     * Define los campos que conformarán la selección de una consulta SQL.
     *
     * Recibe uno o varios identificadores de columna y los valida mediante {@see SQLIdentifierValidator}.
     * No se permiten identificadores duplicados ni volver a definir una selección previamente establecida.
     *
     * Los identificadores validados se almacenan conservando el orden de los argumentos recibidos. A partir
     * de ellos se construye la expresión SQL que se utilizará en la cláusula `SELECT`.
     *
     * La operación utiliza una estructura temporal para procesar y validar todos los identificadores antes
     * de modificar el estado interno del objeto. Por tanto, si se produce una excepción durante la
     * validación, el estado de la selección permanece intacto.
     *
     * @param string ...$fields Identificadores de las columnas que se desean seleccionar.
     * @return self Instancia actual para permitir el encadenamiento de métodos.
     *
     * @throws LogicException Si la selección ya fue definida, no se especifican campos o se proporciona un identificador duplicado.
     * @throws InvalidSQLFormatException Si alguno de los identificadores no cumple el formato SQL permitido.
     */
    public function select(string ...$fields): self {

        if (($this->fields['validate'] ?? null) !== null) {
            throw new LogicException(
                message: "DB::select(...): Los campos ya han sido definidos.",
                code: 500
            );
        }

        if (($fields[0] ?? null) === null) {
            throw new LogicException(
                message: "DB::select(...): Debe especificar al menos un campo.",
                code: 500
            );
        }

        /**
         * Campos personalizados.
         * 
         * @var array{
         *      validate: array<string, non-empty-string>,
         *      select: array<int, non-empty-string>
         * } $customized_fields
         */
        $customized_fields = [];

        foreach ($fields as $key => $field) {
            /** @var int $argument_number */
            $argument_number = $key + 1;

            /** @var non-empty-string $analized_field */
            $analized_field = SQLIdentifierValidator::new(identifier: $field)
                ->validate(
                    method_name: "DB::select(...arg<{$argument_number}>)"
                )->get_identifier();

            if (($customized_fields['validate'][$analized_field] ?? null) !== null) {
                throw new LogicException(
                    message: "DB::select(...arg<{$argument_number}>): El campo «{$analized_field}» ya ha sido incluido en la selección.",
                    code: 500
                );
            }

            $customized_fields['validate'][$analized_field] = $analized_field;
            $customized_fields['select'][] = $analized_field;
        }

        $select = \join(
            separator: ", ",
            array: $customized_fields['select']
        );

        # Observación: esto se hace para impedir la ejecución doble de `DB::select(...)`
        $this->fields = $customized_fields;
        $this->select = $select;

        return $this;
    }

    /**
     * Obtiene la lista de todas las tablas de la base de datos.
     *
     * Este método recupera la lista de tablas de la base de datos en función del motor de base de
     * datos utilizado. Soporta MySQL, MariaDB, PostgreSQL y SQLite.
     *
     * @param int $page Número de página para la paginación de los resultados.
     * @param int $rows Número de filas por página.
     * 
     * @return Paginate Listado paginado de las tablas de la base de datos.
     * @throws PDOException Si ocurre un error en la consulta.
     */
    public static function show_tables(int $page = 1, int $rows = 200): Paginate {
        /** @var DB $db Instancia de la base de datos. */
        $db = self::new();

        $db->set_show_tables(
            show: true
        );

        /** @var Credentials $credentials Credenciales del sistema. */
        $credentials = $db->dbconection->get_credentials();

        /** @var string $drive Motor de la base de datos en uso. */
        $drive = $credentials->get_drive();

        /** @var string $query Consulta SQL para obtener las tablas según el motor de base de datos. */
        $query = match ($drive) {
            "mysql", "mariadb" => "SELECT * FROM information_schema.tables WHERE table_schema = DATABASE()",
            "pgsql" => "SELECT * FROM pg_catalog.pg_tables WHERE schemaname NOT IN ('pg_catalog', 'information_schema')",
            "sqlite" => "SELECT * FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'"
        };

        /** @var Paginate $paginate Resultado de la consulta con paginación aplicada. */
        $paginate = $db->query(query: $query)
            ->paginate(
                page: $page,
                rows: $rows
            );

        $db->set_show_tables(
            show: false
        );

        return $paginate;
    }

    /**
     * Actualiza los registros de una tabla SQL.
     *
     * Genera y ejecuta una sentencia `UPDATE` sobre la tabla configurada mediante
     * {@see self::from()} o {@see self::query()}, aplicando las condiciones establecidas
     * con {@see self::where()} u otros métodos del constructor de consultas.
     *
     * Los nombres de los campos se validan con {@see SQLIdentifierValidator}. La validación
     * recorta los extremos (`trim`) y el identificador resultante se utiliza para construir
     * el marcador del parámetro; la asignación `SET` conserva el nombre original de la clave
     * en `$fields`. Los valores se enlazan como parámetros PDO y nunca se interpolan en la
     * sentencia. Si un campo ya existe como parámetro de la consulta (por ejemplo, en la
     * cláusula `WHERE`), se genera un marcador alternativo para evitar colisiones.
     *
     * Si algún nombre de campo no cumple el formato SQL permitido, se lanza
     * {@see InvalidSQLFormatException} y la sentencia no se ejecuta.
     *
     * En modo de prueba (`$test = true`) devuelve la sentencia SQL generada sin ejecutarla;
     * en modo normal devuelve el resultado de la ejecución.
     *
     * Ejemplo de uso:
     * ```php
     * $db->from('products')
     *     ->where(Predicate::equal(field: 'id', value: 1))
     *     ->update(fields: ['price' => 100]);
     * ```
     *
     * @param array<string, mixed> $fields Arreglo asociativo con los nombres de los campos
     *                                      y los nuevos valores que se asignarán.
     * @param bool $test Indica si se ejecutará en modo de prueba (`true`) o en modo real (`false`).
     *
     * @return string|bool Retorna la consulta SQL generada si `$test` es `true`;
     *                     de lo contrario, retorna `true` si la actualización se ejecutó con éxito
     *                     o `false` si falló.
     *
     * @throws Error Si `$fields` está vacío o no se ha definido una tabla antes de actualizar.
     * @throws InvalidSQLFormatException Si alguno de los nombres de campo no cumple el formato SQL permitido.
     * @throws PDOException Si ocurre un error al preparar la consulta (incluido el caso en que
     *                      `PDO::prepare()` devuelva `false`) o al ejecutarla.
     * @throws Exception Si la operación de la instancia ya fue definida previamente.
     *
     * @since 3.0.0
     */
    public function update(array $fields, bool $test = false): string | bool {
        $this->set_operation(operation: self::UPDATE);

        if ($this->empty(value: $fields)) {
            throw new Error("Especifique los campos a modificar\n<br>");
        }

        if ($this->empty($this->table)) {
            throw new Error("Debe seleccionar la tabla que desea modificar");
        }

        $this->set_options();

        /** @var array $new_fields */
        $new_fields = [];

        /** @var array $params */
        $params = [];

        foreach ($fields as $field => $value) {
            $key = ':' . SQLIdentifierValidator::new(
                identifier: $field
            )->validate(
                method_name: 'DB::update(...)'
            )->get_identifier();

            if (\array_key_exists($key, $this->param)) {
                \array_push($new_fields, "{$field} = {$key}_v");
                $this->param["{$key}_v"] = $value;

                continue;
            }

            \array_push($new_fields, "{$field} = {$key}");
            $this->param[$key] = $value;
        }

        $params = $this->param;

        /** @var string[] $query_array */
        $query_array = ["UPDATE {$this->table} SET " . \join(
            separator: ", ",
            array: $new_fields
        )];

        if (!($this->empty($this->options))) {
            $query_array[] = $this->options;
        }

        $query = \join(
            separator: "",
            array: $query_array
        );

        $this->clean();

        if ($test) {
            return $query;
        }

        /** @var false|\PDOStatement $stmt */
        $stmt = $this->pdo->prepare(query: $query);

        if ($stmt === false) {
            $errorInfo = $this->pdo->errorInfo();

            throw new PDOException(
                message: sprintf(
                    'No se pudo preparar la consulta SQL [%s]: %s',
                    $errorInfo[0] ?? 'HY000',
                    $errorInfo[2] ?? 'Error desconocido de PDO'
                ),
                code: (int) ($errorInfo[1] ?? 0)
            );
        }

        return $stmt->execute(params: $params);
    }

    /**
     * Elimina registros de una tabla
     *
     * @param boolean $test
     * @return string|bool
     */
    public function delete(bool $test = false): string | bool {
        $this->set_operation(self::DELETE);

        /**
         * Indica si el proceso se ha completado.
         * 
         * @var boolean
         */
        $completed = false;

        $query = $this->get_query();
        $param = $this->param;

        $this->clean();

        if ($test) {
            return $query;
        }

        $stmt = $this->pdo->prepare(query: $query);
        $completed = $stmt->execute(params: $param);

        return $completed;
    }

    /**
     * Establece la tabla de la consulta SQL.
     *
     * Este método define la tabla sobre la cual se ejecutará la consulta,
     * eliminando espacios en blanco adicionales en el nombre de la tabla.
     *
     * @param string $table Nombre de la tabla a utilizar en la consulta.
     * @return self Instancia actual del objeto para permitir encadenamiento de métodos.
     */
    public function from(string $table): self {
        $this->table = SQLIdentifierValidator::new(
            identifier: $table
        )->validate(
            method_name: 'DB::from(...)'
        )->get_identifier();

        return $this;
    }

    /**
     * Devuelve registros de una tabla
     *
     * @return array
     */
    /**
     * Ejecuta la consulta y devuelve filas.
     *
     * Si no se definió `limit()` y no se pidió `all()` / modo ilimitado, aplica
     * {@see self::DEFAULT_GET_LIMIT} como tope de seguridad.
     *
     * @param array $param Parámetros adicionales de la consulta preparada
     * @return array
     */
    public function get(array $param = []): array {
        $this->apply_safe_get_limit();

        /**
         * Datos de la consulta
         * 
         * @var array
         */
        $data = [];

        /** @var string $query */
        $query = $this->get_query();

        $this->param = [...$this->param, ...$param];

        if ($this->empty(value: $query)) {
            throw new Error("La consulta no puede estar vacía", 500);
        }

        $stmt = $this->pdo->prepare(query: $query);
        $stmt->execute($this->param);

        $this->clean();
        $data = $stmt->fetchAll(mode: PDO::FETCH_ASSOC);

        return $data;
    }

    /**
     * Como `get()`, pero **sin tope de seguridad**: puede devolver toda la tabla.
     *
     * Peligroso con volúmenes masivos (memoria / tiempo). Prefiera `paginate()` o
     * un `limit()` explícito. Use solo si el conjunto es acotado a propósito.
     *
     * @param array $param Parámetros adicionales de la consulta preparada
     * @return array
     */
    public function all(array $param = []): array {
        $this->allow_unlimited = true;
        $this->limit = -1;

        return $this->get(param: $param);
    }

    /**
     * Aplica {@see self::DEFAULT_GET_LIMIT} si el builder no tiene límite y no es ilimitado.
     * 
     * @return void
     */
    private function apply_safe_get_limit(): void {
        if ($this->allow_unlimited) {
            return;
        }

        // -1 (int o string) = sin limit() del usuario → tope de seguridad
        if ($this->limit === -1 || $this->limit === '-1') {
            $this->limit = self::DEFAULT_GET_LIMIT;
        }
    }

    /**
     * Obtiene el primer registro de la consulta SQL.
     *
     * Este método ejecuta la consulta SQL actual y devuelve el primer registro encontrado.
     * Si la consulta no está definida, intenta establecer una consulta `SELECT`.
     * En caso de que la consulta siga vacía, lanza un error.
     * 
     * @param array $param Parámetros adicionales para la consulta preparada.
     * @return array Primer registro obtenido de la base de datos o un array vacío si no hay resultados.
     * @throws Error Si la consulta SQL está vacía antes de ejecutarse.
     */
    public function first(array $param = []): array {
        $data = [];

        // Genera la consulta si no es personalizada.
        if (!$this->custom) {
            $this->get_query();
        }

        // Agrega parámetros adicionales a la consulta.
        $this->param = [...$this->param, ...$param];

        // Si la consulta está vacía, intenta establecer una consulta SELECT.
        if ($this->empty(value: $this->query)) {
            $this->select();
        }

        // Si la consulta sigue vacía, lanza un error.
        if ($this->empty(value: $this->query)) {
            throw new Error("La consulta SQL no puede estar vacía");
        }

        // Prepara y ejecuta la consulta.
        $stmt = $this->pdo->prepare(query: $this->query);
        $stmt->execute(params: $this->param);

        // Obtiene el primer registro como un array asociativo.
        $data = $stmt->fetch(mode: PDO::FETCH_ASSOC);

        // Limpia el estado del objeto para futuras consultas.
        $this->clean();

        // Retorna el primer registro o un array vacío si no hay resultados.
        return $data !== false ? $data : [];
    }


    /**
     * Devuelve una consulta SQL construída a partir del constructor
     * de consulta de DLCore.
     *
     * @return string
     */
    public function get_query(): string {
        $this->load_table();

        if ($this->customized) {
            $this->set_options();

            $options = $this->options;
            $query = $this->query;
            $params = $this->param;

            $this->clean();

            $this->options = $options;
            $this->query = "{$query}{$this->options}";
            $this->param = $params;

            return $this->query;
        }

        $this->load_operation();

        /** @var string|null $operation */
        $operation = $this->get_operation();

        /**
         * @var string $query Sentencia SQL.
         */
        $query = "";

        $this->set_options();

        // Tipos de consultas elegidas:
        if ($this->empty(value: $this->table)) {
            throw new Error("Debe seleccionar una tabla");
        }

        if ($this->empty(value: $this->select)) {
            $this->select = "*";
        }

        if ($this->is_select()) {
            $query = "{$operation} {$this->select} FROM {$this->table} {$this->options}";
        }

        if ($this->is_update()) {
            // echo PHP_EOL . $this->update;
            $query = $this->update . " {$this->table}";
        }

        if ($this->is_delete()) {
            $query = "{$operation} FROM {$this->table}{$this->options}";
        }

        if (!($this->empty(value: $this->queryLast)) && !($this->empty(value: $this->column))) {
            $query = "SELECT {$this->select} FROM {$this->table} WHERE {$this->column} = (SELECT MAX({$this->column}) FROM {$this->table}) LIMIT 1";
        }

        if ($this->empty(value: $query)) {
            $this->select();
        }

        $param = $this->param;
        $this->clean();

        $this->query = $query;
        $this->param = $param;

        return $query;
    }

    /**
     * Determina si un valor se considera vacío.
     *
     * Reglas:
     * - `string`: es vacío si queda sin caracteres tras aplicar `trim()`
     *   (cadena vacía o solo espacios en blanco).
     * - `array`: es vacío si no contiene ningún elemento (`[]`).
     *
     * Nota: el contenido de los elementos no se evalúa. Un array como `[null]`,
     * `[0]` o `['id' => 1]` NO se considera vacío, porque tiene al menos un elemento.
     *
     * @param array|string $value Valor a evaluar.
     * @return bool `true` si el valor se considera vacío; `false` en caso contrario.
     */
    private function empty(array | string $value): bool {
        return $value === [] || (\is_string($value) && \trim($value) === '');
    }

    /**  
     * Inserta registros en una tabla SQL.
     *
     * Este método permite insertar datos en una tabla de la base de datos. 
     * Puede manejar tanto una única inserción como inserciones múltiples en un solo proceso.
     * También admite un modo de prueba (`test`), en el cual solo devuelve la consulta generada sin ejecutarla.
     *
     * @param array $fields Arreglo asociativo con los nombres de los campos y sus respectivos valores.
     *                      Para múltiples inserciones, se debe proporcionar un arreglo de arreglos.
     * @param bool $test Indica si se ejecutará en modo de prueba (`true`) o en modo real (`false`).
     *                   Si es `true`, devuelve la consulta SQL generada en formato de cadena.
     *
     * @throws Error Si no se ha definido una tabla antes de ejecutar la inserción.
     *
     * @return string|bool Retorna `true` si la inserción se ejecuta con éxito, `false` si falla.
     *                     En modo de prueba, retorna la consulta SQL en formato de cadena.
     */
    public function insert(array $fields, bool $test = false): string|bool {
        $this->set_operation(operation: self::INSERT);
        return $this->create(fields: $fields, test: $test);
    }

    /**
     * Inserta o reemplaza registros en una tabla SQL.
     * 
     * Utiliza la operación REPLACE, que inserta un nuevo registro o reemplaza 
     * uno existente si la clave primaria o índice único coincide.
     *
     * @param array $fields Datos a insertar o reemplazar.
     * @param bool $test Determina si se ejecuta en modo de prueba (true) o real (false).
     * @return string|bool Retorna la consulta SQL en modo prueba o `true`/`false` en ejecución real.
     * 
     * @throws Exception
     */
    public function replace(array $fields, bool $test = false): string|bool {
        $credentials = $this->dbconection->get_credentials();

        /** @var string $drive */
        $drive = $credentials->get_drive();

        if (!\in_array($drive, self::DRIVERS, true)) {
            throw new Exception("REPLACE INTO no es compatible con {$drive}. Solo está disponible para MySQL/MariaDB", 500);
        }

        $this->set_operation(operation: self::REPLACE);
        return $this->create(fields: $fields, test: $test, operation: self::REPLACE);
    }


    /**
     * Crea un nuevo registro en la tabla especificada.
     *
     * @param array $fields Campos y valores a insertar en la tabla.
     * @param bool $test Determina si la consulta se ejecuta en modo de prueba o realmente en la base de datos.
     * @param string $operation Tipo de operación SQL a realizar, por defecto es INSERT.
     * @return string|bool Devuelve la consulta SQL en modo de prueba o true/false dependiendo del éxito de la ejecución.
     *
     * @throws Error Si no se ha seleccionado una tabla válida.
     */
    private function create(array $fields, bool $test = false, string $operation = self::INSERT): string|bool {
        $table = $this->table;

        /** @var Credentials $drive */
        $drive = $this->dbconection->get_credentials();

        if ($this->empty($table)) {
            throw new Error("Seleccione una tabla");
        }

        $keys = [];
        $new_keys = [];
        $values = [];

        foreach ($fields as $key => $value) {
            if (\is_string($key)) {
                \array_push(array: $keys, values: $this->get_field_quote($key));
                \array_push(array: $new_keys, values: ":{$key}");

                $values[":{$key}"] = $value;
            }

            if (\is_array(value: $value) && is_numeric(value: $key)) {
                $register = [];

                foreach ($value as $new_key => $new_value) {
                    if ($key === 0) {
                        \array_push($keys, $this->get_field_quote($new_key));
                        \array_push($new_keys, ":$new_key");
                    }

                    $register[":{$new_key}"] = $new_value;
                }

                \array_push(array: $values, values: $register);
            }
        }

        $this->select = \join(separator: ", ", array: $keys);
        $this->values = $values;
        $this->new_keys = \join(separator: ", ", array: $new_keys);

        // TODO: esto debe contrastarse frente a un enumerador.
        $query = \in_array(needle: $drive, haystack: self::DRIVERS)
            ? "{$operation} INTO `{$this->table}` ({$this->select}) VALUES ({$this->new_keys})"
            : "{$operation} INTO {$this->table} ({$this->select}) VALUES ({$this->new_keys})";

        if (!$test) {
            $stmt = $this->pdo->prepare(query: $query);

            if (\array_key_exists(0, $this->values)) {
                $this->pdo->beginTransaction();

                foreach ($this->values as $register) {
                    $stmt->execute($register);
                }

                $this->clean();
                return $this->pdo->commit();
            }

            $this->clean();
            return $stmt->execute(params: $this->values);
        }

        if ($test) {
            $this->clean();
            return $query;
        }

        return false;
    }

    /**
     * Devuelve el nombre de un campo con las comillas adecuadas según el motor de base de datos.
     *
     * Para MySQL/MariaDB, usa backticks (` `).  
     * Para otros motores como PostgreSQL o SQLite, usa comillas dobles (" ").  
     *
     * @param string $field Nombre del campo a entrecomillar.
     * @return string Nombre del campo con las comillas correspondientes.
     */
    private function get_field_quote(string $field): string {
        $field = \trim($field);

        /** Obtiene las credenciales de la base de datos desde las variables de entorno. */
        $credentials = $this->dbconection->get_credentials();

        /** @var string $drive Motor de base de datos en uso. */
        $drive = $credentials->get_drive();

        return \in_array(needle: $drive, haystack: self::DRIVERS)
            ? "`{$field}`"
            : "\"{$field}\"";
    }


    /**
     * Es exactamente lo mismo que `$this->from(string $tabla)`, pero un poco más
     * semántico.
     *
     * @param string $table
     * @return self
     */
    public function to(string $table): self {
        $this->from($table);
        return $this;
    }

    /**
     * Opciones de la consulta
     *
     * @return void
     */
    private function set_options(): void {
        $options = [];

        if (\trim($this->filter) !== '') {
            $options[] = " {$this->filter}";
        }

        if ($this->group_by !== null) {
            $options[] = $this->group_by;
        }

        if (\trim($this->order_by) !== '') {
            $options[] = $this->order_by;
        }

        /** @var string $limit */
        $limit = $this->get_limit();

        if ($limit) {
            $options[] = $limit;
        }

        $this->options = \join(
            separator: " ",
            array: $options
        );
    }

    /**
     * Devuelve el límite compatible con el motor de base de datos que se esté utilizando
     *
     * @return string|null
     */
    private function get_limit(): ?string {
        /** @var int|string $limit */
        $limit = $this->limit;

        // -1 / "-1" = sin cláusula LIMIT (p. ej. all() o ilimitado explícito)
        if ($limit === -1 || $limit === '-1') {
            return null;
        }

        $limit_str = \is_string($limit)
            ? \trim($limit)
            : (string) $limit;

        /** @var boolean $is_limit */
        $is_limit = ((int) $limit_str > 0) || ($limit_str === '0') || \str_contains($limit_str, ',');

        if (!$is_limit) {
            return null;
        }

        $limit = $limit_str;

        $parts = explode(",", $limit);

        if (\count($parts) < 2) {
            $this->set_params(key: "limit", value: (int) $limit);
            return "LIMIT :limit";
        }

        foreach ($parts as &$part) {
            if (!\is_string($part)) {
                continue;
            }

            $part = \trim($part);
        }

        /** @var string|int $offset */
        $offset = $parts[0];

        /** @var string|int $rows */
        $rows = $parts[1];

        $this->set_params(key: "offset", value: (int) $offset)
            ->set_params(key: "rows", value: (int) $rows);

        /** Credenciales del sistema */
        $credentials = $this->dbconection->get_credentials();

        /** @var string $drive */
        $drive = $credentials->get_drive();

        /** @var bool $is_mysql */
        $is_mysql = \in_array($drive, self::DRIVERS);

        if ($is_mysql) {
            return " LIMIT :offset, :rows";
        }

        return " LIMIT :rows OFFSET :offset";
    }

    /**
     * Agrega una condición a la cláusula `WHERE` de la consulta SQL.
     *
     * Recibe un {@see Predicate}, que agrupa el campo, el operador de comparación, el valor y el
     * operador lógico de la condición:
     *
     * ```
     * Predicate = ( field, operator, value, logical_operator )
     * ```
     *
     * Las condiciones sucesivas se unen con el operador lógico de cada predicado (`LogicalOperator::AND`
     * por defecto). El operador lógico del primer predicado no se utiliza, porque no hay una condición
     * previa a la cual unirlo.
     *
     * El fragmento resultante se almacena en la propiedad interna de condiciones y se reconstruye como `WHERE …`
     * listo para el constructor de consultas. El valor nunca se interpola: se envía como parámetro preparado.
     *
     * Ejemplo de uso:
     * ```php
     * // Una condición
     * $db->where(predicate: Predicate::greater_than(
     *     field: 'price',
     *     value: '100'
     * ))->get();
     *
     * // Dos condiciones unidas con OR
     * $db->where(predicate: Predicate::equal(field: 'status', value: 'active'))
     *    ->where(predicate: Predicate::like(
     *        field: 'name',
     *        value: 'Tec%',
     *        logical_operator: LogicalOperator::OR
     *    ))
     *    ->get();
     * ```
     *
     * Generará una cláusula SQL similar a:
     * ```sql
     * WHERE price > :price
     *
     * -- Con dos condiciones y LogicalOperator::OR:
     * WHERE status = :status OR name LIKE :name
     * ```
     *
     * @param Predicate $predicate Condición que se agrega: campo, operador, valor y operador lógico.
     * @return self Instancia actual del constructor, para encadenar llamadas.
     * @since 3.0.0 Recibe un {@see Predicate} en lugar de `$field`, `$operator`, `$value` y `$logical`.
     */
    public function where(Predicate $predicate): self {
        $this->set_conditions($this->conditions, $predicate);
        $this->filter = "WHERE " . implode(" ", $this->conditions);
        return $this;
    }

    /**
     * Agrega una condición a la cláusula `HAVING` de la consulta SQL.
     *
     * La cláusula `HAVING` filtra los resultados **después** de una operación de agrupación
     * (`GROUP BY`), por ejemplo sobre el resultado de una agregación. Igual que {@see self::where()},
     * recibe un {@see Predicate}, que agrupa el campo, el operador de comparación, el valor y el
     * operador lógico de la condición:
     *
     * ```
     * Predicate = ( field, operator, value, logical_operator )
     * ```
     *
     * El campo ya llega validado: {@see Predicate} comprueba que sea un identificador SQL válido, por lo que
     * no se pueden pasar expresiones. Para filtrar por una agregación, el campo debe ser el **alias** definido
     * en la selección, no la expresión:
     *
     * ```
     * SELECT category, COUNT(*) AS total ... GROUP BY category HAVING total > 10    ✓  (alias)
     * SELECT category, COUNT(*) AS total ... GROUP BY category HAVING COUNT(*) > 10 ✗  (expresión)
     * ```
     *
     * Las condiciones sucesivas se unen con el operador lógico de cada predicado (`LogicalOperator::AND`
     * por defecto). El operador lógico del primer predicado no se utiliza, porque no hay una condición previa
     * a la cual unirlo. El valor nunca se interpola: se envía como parámetro preparado.
     *
     * Ejemplo de uso:
     * ```php
     * $db->group_by('category')
     *    ->having(predicate: Predicate::greater_than(
     *        field: 'total',
     *        value: '10'
     *    ))
     *    ->get();
     * ```
     *
     * Generará una cláusula SQL similar a:
     * ```sql
     * HAVING total > :total
     * ```
     *
     * @param Predicate $predicate Condición que se agrega: campo (alias), operador, valor y operador lógico.
     *
     * @return self Instancia actual del constructor, para encadenar llamadas.
     *
     * @since 3.0.0 Recibe un {@see Predicate} en lugar de `$field`, `$operator`, `$value` y `$logical`.
     */
    public function having(Predicate $predicate): self {
        $this->set_conditions($this->conditions, $predicate);

        $this->filter = "HAVING " . implode(" ", $this->conditions);
        return $this;
    }


    /**
     * Permite crear una sentencia SQL personalizada para
     * posteriormente ser ejecutada.
     *
     * @param string $query Consulta personalizada SQL
     * @return self
     */
    public function query(string $query): self {
        $this->clean();
        $this->customized = true;
        $this->custom = true;
        $this->query = \trim($query);

        return $this;
    }

    /**
     * Devuelve el último registro de la base de datos en función
     * de la columna seleccionada.
     *
     * @param string $column
     * @param boolean $test
     * @return string | array
     */
    public function last(string $column, bool $test = false): string | array {
        $this->queryLast = "LAST";
        $this->column = trim($column);

        $query = $this->get_query();
        $query = trim($query);

        if ($test) {
            return $query;
        }

        $stmt = $this->pdo->prepare($query);
        $stmt->execute();

        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        return $data !== FALSE
            ? $data
            : [];
    }

    /**
     * Selecciona el máximo valor de un campo seleccionado.
     *
     * @param string $column
     * @param boolean $test
     * @return string | array
     */
    public function max(string $column, bool $test = false): string | array {
        return $this->min_max($column, AggregateExtreme::MAX, $test);
    }

    /**
     * Encuentra el valor numérmico más pequeño de una columna previamente seleccionada, es decir, MIN(column).
     *
     * @param string $column
     * @param boolean $test
     * @return string|array
     */
    public function min(string $column, bool $test = false): string | array {
        return $this->min_max($column, AggregateExtreme::MIN, $test);
    }

    /**
     * Encuentra el valor numérico mínimo o máximo en función de la opción elegida en `$mode`.
     *
     * @param string $column Nombre de la columna sobre la cual se desea obtener el valor mínimo o máximo.
     * @param AggregateExtreme $mode Indica la función de agregación SQL a utilizar, es decir, MIN o MAX.
     * @param boolean $test Indicar si se obtiene un string para una prueba automátizada.
     * @return string|array
     * 
     * @throws InvalidSQLFormatException;
     */
    private function min_max(string $column, AggregateExtreme $mode = AggregateExtreme::MIN, bool $test = false): string | array {
        if ($this->empty($this->table)) {
            throw new Error("Debe seleccionar una tabla primero\n<br>");
        }

        SQLIdentifierValidator::new($column)->validate();

        $query = "SELECT {$mode->value}({$column}) AS {$column} FROM {$this->table}";

        if ($test) {
            return $query;
        }

        $stmt = $this->pdo->prepare($query);
        $stmt->execute();

        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        return \is_array($data)
            ? $data
            : [];
    }

    /**
     * Contabiliza la cantidad de registros almacenados en una tabla.
     *
     * @param string $column
     * @param boolean $test
     * @return string | array
     * 
     * @throws InvalidSQLFormatException
     */
    public function count(string $column = "*", bool $test = false): string | array {
        $this->set_options();

        if ($column !== "*") {
            SQLIdentifierValidator::new($column)->validate();
        }

        /**
         * Indica una condicional
         * 
         * @var string $where
         */
        $where = \trim($this->filter);

        $column = \trim($column);

        /** @var string $column_name */
        $column_name = $column !== "*" ? $column : 'count';

        if ($this->empty($this->table)) {
            throw new Error("Debe seleccionar una tabla primero\n<br>");
        }

        $this->table = \trim($this->table);
        $query = "SELECT COUNT({$column}) AS {$column_name} FROM {$this->table}";

        if (!empty($where)) {
            $query = "SELECT COUNT({$column}) AS {$column_name} FROM {$this->table} {$where}";
        }

        if ($test) {
            return \trim($query);
        }

        $stmt = $this->pdo->prepare($query);
        $stmt->execute($this->param);

        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        return \is_array($data)
            ? $data
            : [];
    }

    /**
     * Ordena de forma descendiente o ascendiente los registros
     * de una tabla en función de una columna seleccionada
     *
     * @param string $columns Columnas
     * @return self
     */
    public function order_by(string ...$columns): self {
        $columns = join(", ", $columns);
        $this->order_by = " ORDER BY {$columns}";
        return $this;
    }

    /**
     * Se indica que se desea obtener el orden en forma ascendente
     * en función de la columna seleccionada.
     *
     * @return self
     */
    public function asc(): self {
        $this->order_by .= " ASC";
        return $this;
    }

    /**
     * Se indica que se desea obtener registros en forma descendente.
     *
     * @return self
     */
    public function desc(): self {
        $this->order_by .= " DESC";
        return $this;
    }

    /**
     * Devuelve una única instancia del objeto DB
     *
     * @return self
     */
    public static function get_instance(string $timezone = '+00:00'): self {
        if (!self::$instance) {
            self::$instance = new static($timezone);
        }

        self::$instance->clean();

        return self::$instance;
    }

    /**
     * Devuelve una instancia de DB
     * 
     * @param string $timezone Zona horaria elegida
     * @return static
     */
    public static function new(string $timezone = '+00:00'): static {
        return new static(
            timezone: $timezone
        );
    }
}
