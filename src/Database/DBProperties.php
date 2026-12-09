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
 * Continene las propiedades y en algunos casos, métodos de la base de datos.
 * 
 * @package DLCore\Database;
 * 
 * @author David E Luna M <davidlunamontilla@gmail.com>
 * @copyright 2023 David E Luna M
 * @license AGPL-3.0 license
 */
trait DBProperties {

    /**
     * Constante que representa la operación de inserción en una consulta SQL.
     * 
     * Esta constante se utiliza para indicar que la operación que se va a realizar es una inserción de datos en la base de datos.
     * Se utiliza en consultas de tipo `INSERT INTO`.
     * 
     * @var string
     */
    protected const string INSERT = 'INSERT';

    /**
     * Define la acción de reemplazo en las consultas SQL.
     *
     * Esta constante se utiliza para especificar que la operación en una consulta SQL debe
     * ser un reemplazo en lugar de una inserción o actualización normal. El comando `REPLACE`
     * funciona similar a un `INSERT`, pero si un registro con una clave primaria existente
     * ya está presente, este registro será reemplazado por el nuevo, en lugar de causar un error
     * de clave duplicada.
     *
     * En este ejemplo, si los valores para la clave primaria ya existen, el registro será reemplazado
     * por los nuevos valores.
     *
     * @var string
     */
    protected const string REPLACE = 'REPLACE';


    /**
     * Constante que representa la operación de selección en una consulta SQL.
     * 
     * Esta constante se utiliza para indicar que la operación que se va a realizar es una consulta de selección de datos desde la base de datos.
     * Se utiliza en consultas de tipo `SELECT`.
     * 
     * @var string
     */
    protected const string SELECT = 'SELECT';

    /**
     * Constante que representa la operación de actualización en una consulta SQL.
     * 
     * Esta constante se utiliza para indicar que la operación que se va a realizar es una actualización de datos en la base de datos.
     * Se utiliza en consultas de tipo `UPDATE`.
     * 
     * @var string
     */
    protected const string UPDATE = 'UPDATE';

    /**
     * Constante que representa la operación de eliminación en una consulta SQL.
     * 
     * Esta constante se utiliza para indicar que la operación que se va a realizar es una eliminación de datos en la base de datos.
     * Se utiliza en consultas de tipo `DELETE`.
     * 
     * @var string
     */
    protected const string DELETE = 'DELETE';

    /**
     * Motores de base de datos compatibles con la sentencia REPLACE INTO.
     *
     * @const string[] DRIVERS Lista de motores soportados.
     */
    protected const array DRIVERS = ['mysql', 'mariadb'];

    /**
     * Indica si la consulta actual es para obtener la lista de tablas de la base de datos.
     *
     * @var bool $show_tables
     */
    protected bool $show_tables = false;

    /**
     * Objeto PDO
     *
     * @var \PDO
     */
    protected \PDO $pdo;

    /**
     * Almacena la expresión condicional utilizada para filtrar los resultados de una consulta SQL.
     *
     * Contiene la definición de las condiciones de filtrado que se incorporarán
     * a la consulta durante su construcción.
     *
     * @var string $filter
     */
    protected string $filter = "";

    /**
     * Determina el límite de registros a devolver.
     * `-1` = sin límite explícito del builder (antes de aplicar el tope de seguridad en get()).
     *
     * @var integer|string
     */
    protected int|string $limit = -1;

    /**
     * Si es true, `get()` no aplica el tope de seguridad (uso de `all()`).
     *
     * @var bool
     */
    protected bool $allow_unlimited = false;

    /**
     * Lugar donde se define si la estructura SQL se trata de una actualización.
     *
     * @var string
     */
    protected string $update = "";

    /**
     * Lugar donde almacena la definción de una estructura SQL para la eliminación de registros.
     *
     * @var string
     */
    protected string $delete = "";

    /**
     * Lugar donde se almacena la definición de la estructura SQL para insertar nuevos registros.
     *
     * @var string
     */
    protected string $insert = "";

    /**
     * Definición de la estructura SQL donde se define la consulta de datos en una tabla.
     *
     * @var string
     */
    protected string $select = '';

    /**
     * Los campos del formulario que se van a utilizar para 
     *
     * @var array|string
     */
    public array|string $fields = "*";

    /**
     * Nombre de la tabla con la que se va a interactuar al momento de ejecutar
     * una consulta SQL.
     *
     * @var string|null
     */
    protected ?string $table = null;


    /**
     * Almacén de una estructura SQL.
     *
     * @var string
     */
    protected string $query = "";

    /**
     * Almacena información en el que deben agruparse las columnas
     *
     * @var string|null
     */
    protected ?string $group_by = null;

    protected string $new_keys = "";

    protected array $values = [];

    /**
     * Parámetros de una consulta SQL
     *
     * @var array
     */
    protected array $param = [];

    /**
     * Permite determinar si el usuario ha creado una consulta
     * personalizada.
     *
     * @var boolean
     */
    protected bool $custom = false;

    /**
     * Opciones adicionales de la consulta SQL
     *
     * @var string
     */
    protected string $options = "";

    /**
     * Permite indicar el tipo de consulta que se quiere generar.
     * En este caso, el último registro de una tabla en función de
     * su columna.
     *
     * @var string
     */
    protected string $queryLast = "";

    /**
     * Es la columna con el valor máximo seleccionado.
     */
    protected string $column = "";

    /**
     * Contiene parte de la información que ayudará a armar la sentencia SQL.
     * En este caso, el parámetro que indica al motor de base de datos que 
     * ordenen los registros de la tabla en función de la columna
     *
     * @var string
     */
    protected string $order_by = "";

    /**
     * Dirección de ordenamiendo de los registros de la tabla.
     *
     * @var string
     */
    protected string $orderDirection = "ASC";


    /**
     * Ayuda a determinar si la consulta es personalizada o no
     *
     * @var boolean
     */
    protected bool $customized = false;

    /**
     * Almacena la operación actual de la consulta (SELECT, UPDATE, DELETE, etc.).
     * 
     * Se utiliza para determinar qué tipo de operación se realizará en la consulta SQL.
     * 
     * Por defecto, la operación es una cadena vacía, pero se establece explícitamente cuando se elige una operación 
     * como `select()`, `update()`, `delete()`, entre otras.
     *
     * @var string|null $operation
     */
    protected ?string $operation = null;

    /**
     * Propiedad que define la operación por defecto que se utilizará en la consulta.
     * 
     * Si no se ha establecido una operación explícita mediante métodos como `select()`, `update()`, `delete()`, 
     * esta propiedad se utiliza para asignar el valor predeterminado, que en este caso es "SELECT".
     *
     * @var string
     */
    protected string $default_operation = "SELECT";
}
