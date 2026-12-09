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

/**
 * Proporciona las propiedades compartidas para la construcción y ejecución
 * de consultas SQL en la capa de acceso a datos.
 *
 * Este trait centraliza las constantes que identifican las operaciones SQL
 * y el estado interno utilizado por el constructor de consultas. Incluye
 * propiedades para gestionar la conexión PDO, las cláusulas de consulta,
 * los parámetros, los campos seleccionados y las operaciones de escritura.
 *
 * @package DLCore\Database
 * @author David E Luna M <davidlunamontilla@gmail.com>
 * @copyright 2026 David E Luna M
 * @license AGPL-3.0-or-later
 */
trait DBProperties {

    /**
     * Identificador de la operación SQL de inserción.
     *
     * Se utiliza para construir sentencias `INSERT`.
     *
     * @var string
     */
    protected const string INSERT = 'INSERT';

    /**
     * Identificador de la operación SQL de reemplazo.
     *
     * Se utiliza para construir sentencias `REPLACE`. Esta operación permite
     * insertar un registro o reemplazar uno existente cuando se produce una
     * coincidencia con una clave única o primaria, según las reglas del motor
     * de base de datos.
     *
     * @var string
     */
    protected const string REPLACE = 'REPLACE';

    /**
     * Identificador de la operación SQL de selección.
     *
     * Se utiliza para construir sentencias `SELECT`.
     *
     * @var string
     */
    protected const string SELECT = 'SELECT';

    /**
     * Identificador de la operación SQL de actualización.
     *
     * Se utiliza para construir sentencias `UPDATE`.
     *
     * @var string
     */
    protected const string UPDATE = 'UPDATE';

    /**
     * Identificador de la operación SQL de eliminación.
     *
     * Se utiliza para construir sentencias `DELETE`.
     *
     * @var string
     */
    protected const string DELETE = 'DELETE';

    /**
     * Motores de base de datos compatibles con la sentencia `REPLACE INTO`.
     *
     * @var array<int, string>
     */
    protected const array DRIVERS = ['mysql', 'mariadb'];

    /**
     * Indica si la consulta actual corresponde a la obtención de las tablas
     * disponibles en la base de datos.
     *
     * @var bool
     */
    protected bool $show_tables = false;

    /**
     * Conexión activa con la base de datos.
     *
     * Almacena la instancia de PDO utilizada para ejecutar las consultas SQL.
     *
     * @var \PDO
     */
    protected \PDO $pdo;

    /**
     * Expresión SQL correspondiente a las condiciones de filtrado.
     *
     * Almacena las condiciones que se incorporarán a la cláusula `WHERE`
     * durante la construcción de la consulta.
     *
     * @var string
     */
    protected string $filter = "";

    /**
     * Cantidad máxima de registros que debe devolver la consulta.
     *
     * El valor `-1` indica que no se ha establecido un límite explícito
     * mediante el constructor de consultas. El límite efectivo puede estar
     * condicionado por las restricciones de seguridad aplicadas durante
     * la recuperación de resultados.
     *
     * @var int|string
     */
    protected int|string $limit = -1;

    /**
     * Determina si se permite recuperar registros sin aplicar el límite
     * de seguridad establecido para las consultas ordinarias.
     *
     * @var bool
     */
    protected bool $allow_unlimited = false;

    /**
     * Fragmento SQL correspondiente a una operación de actualización.
     *
     * @var string
     */
    protected string $update = "";

    /**
     * Fragmento SQL correspondiente a una operación de eliminación.
     *
     * @var string
     */
    protected string $delete = "";

    /**
     * Fragmento SQL correspondiente a una operación de inserción.
     *
     * @var string
     */
    protected string $insert = "";

    /**
     * Expresión SQL que representa los campos de la consulta.
     *
     * Se utiliza para almacenar la lista de columnas que se incorporará
     * a la sentencia SQL. Su valor inicial `*` representa la selección
     * de todas las columnas.
     *
     * @var non-empty-string
     */
    protected string $select = "*";

    /**
     * Almacena los identificadores de los campos definidos por el usuario.
     *
     * Mantiene dos representaciones de los campos seleccionados:
     *
     * - `validate`: índice asociativo utilizado para identificar y detectar
     *   campos duplicados.
     * - `select`: lista ordenada que conserva la secuencia de los campos
     *   recibidos y permite construir la expresión SQL de selección.
     *
     * La estructura permanece vacía mientras no se haya definido una
     * selección personalizada.
     *
     * @var array{
     *     validate: array<string, non-empty-string>,
     *     select: array<int, non-empty-string>
     * }
     */
    protected array $fields = [];

    /**
     * Nombre de la tabla sobre la que se ejecutará la consulta SQL.
     *
     * Permanece en `null` mientras no se haya definido una tabla.
     *
     * @var string|null
     */
    protected ?string $table = null;

    /**
     * Sentencia SQL construida para su posterior ejecución.
     *
     * @var string
     */
    protected string $query = "";

    /**
     * Expresión SQL correspondiente a la cláusula `GROUP BY`.
     *
     * Permanece en `null` cuando la consulta no requiere agrupación.
     *
     * @var string|null
     */
    protected ?string $group_by = null;

    /**
     * Lista de columnas utilizadas en la construcción de una operación
     * de inserción.
     *
     * @var string
     */
    protected string $new_keys = "";

    /**
     * Valores asociados a los campos de una operación de escritura.
     *
     * @var array
     */
    protected array $values = [];

    /**
     * Parámetros asociados a la consulta SQL.
     *
     * Almacena los valores que se utilizarán en la vinculación de parámetros
     * durante la ejecución de la sentencia.
     *
     * @var array
     */
    protected array $param = [];

    /**
     * Indica si la consulta fue definida mediante una sentencia SQL
     * personalizada.
     *
     * @var bool
     */
    protected bool $custom = false;

    /**
     * Fragmentos SQL correspondientes a las opciones adicionales
     * de la consulta.
     *
     * @var string
     */
    protected string $options = "";

    /**
     * Expresión SQL utilizada para obtener el último registro según
     * un criterio de selección determinado.
     *
     * @var string
     */
    protected string $queryLast = "";

    /**
     * Nombre de la columna utilizada para determinar el valor máximo.
     *
     * @var string
     */
    protected string $column = "";

    /**
     * Expresión SQL correspondiente a la cláusula `ORDER BY`.
     *
     * @var string
     */
    protected string $order_by = "";

    /**
     * Dirección de ordenamiento de los registros.
     *
     * Su valor inicial `ASC` establece el orden ascendente.
     *
     * @var string
     */
    protected string $orderDirection = "ASC";

    /**
     * Indica si la consulta se encuentra configurada como personalizada.
     *
     * @var bool
     */
    protected bool $customized = false;

    /**
     * Identifica la operación SQL actualmente configurada.
     *
     * Almacena el tipo de operación que se utilizará para construir
     * la consulta, como `SELECT`, `INSERT`, `UPDATE` o `DELETE`.
     *
     * Permanece en `null` mientras no se haya establecido una operación.
     *
     * @var string|null
     */
    protected ?string $operation = null;

    /**
     * Operación SQL predeterminada del constructor de consultas.
     *
     * Se utiliza como operación inicial cuando no se ha establecido
     * explícitamente otra operación.
     *
     * @var string
     */
    protected string $default_operation = "SELECT";
}
