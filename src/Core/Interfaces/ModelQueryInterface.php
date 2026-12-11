<?php

declare(strict_types=1);

namespace DLCore\Core\Interfaces;

use DLCore\Core\Data\SQL\Paginate;
use DLCore\Core\Data\SQL\Predicate;
use DLCore\Database\DB;
use PDO;

/**
 * Contrato de operaciones para consultas mediante modelos.
 *
 * Define los métodos disponibles para construir consultas SQL, recuperar
 * registros, insertar, actualizar y eliminar información, realizar
 * operaciones de agregación e inspeccionar la conexión de base de datos.
 *
 * Permite delegar las operaciones de consulta a DB y proporciona una
 * interfaz uniforme para las implementaciones de ModelQuery.
 *
 * @package DLCore\Database
 *
 * @version v0.0.1
 * @license AGPL-3.0-or-later
 * @author David E Luna M
 * @copyright Copyright (c) 2026 David E Luna M
 */
interface ModelQueryInterface {

    /**
     * Crea una instancia asociada a una conexión de base de datos.
     *
     * @param DB $db Instancia de conexión de base de datos.
     *
     * @return self Instancia de la implementación del contrato.
     */
    public static function new(DB $db): self;

    /**
     * Establece una condición para filtrar los registros de la consulta.
     *
     * @param Predicate $predicate Condición que se aplicará a la consulta.
     *
     * @return DB Instancia de DB para continuar construyendo la consulta.
     */
    public function where(Predicate $predicate): DB;

    /**
     * Establece una condición para filtrar los resultados agrupados.
     *
     * @param Predicate $predicate Condición que se aplicará sobre los grupos.
     *
     * @return DB Instancia de DB para continuar construyendo la consulta.
     */
    public function having(Predicate $predicate): DB;

    /**
     * Recupera los registros correspondientes a la consulta actual.
     *
     * @param array $param Parámetros que se utilizarán durante la ejecución.
     *
     * @return array Registros obtenidos.
     */
    public function get(array $param = []): array;

    /**
     * Recupera el primer registro correspondiente a la consulta.
     *
     * @param array $param Parámetros que se utilizarán durante la ejecución.
     *
     * @return array Primer registro obtenido.
     */
    public function first(array $param = []): array;

    /**
     * Define los campos que se utilizarán en la selección de registros.
     *
     * @param string ...$fields Campos que se incluirán en la selección.
     *
     * @return DB Instancia de DB para continuar construyendo la consulta.
     */
    public function select(string ...$fields): DB;

    /**
     * Inserta un nuevo registro.
     *
     * @param array $fields Campos y valores que se insertarán.
     * @param bool $test Indicador del modo de ejecución.
     *
     * @return string|bool Resultado de la operación.
     */
    public function create(array $fields, bool $test = false): string|bool;

    /**
     * Elimina los registros que cumplen la condición especificada.
     *
     * @param Predicate $predicate Condición que determina los registros afectados.
     * @param bool $test Indicador del modo de ejecución.
     *
     * @return string|bool Resultado de la operación.
     */
    public function delete(Predicate $predicate, bool $test = false): string|bool;

    /**
     * Actualiza los campos de los registros que cumplen la condición.
     *
     * @param Predicate $predicate Condición que determina los registros afectados.
     * @param array $fields Campos y valores que se actualizarán.
     * @param bool $test Indicador del modo de ejecución.
     *
     * @return string|bool Resultado de la operación.
     */
    public function update(
        Predicate $predicate,
        array $fields = [],
        bool $test = false
    ): string|bool;

    /**
     * Recupera todos los registros correspondientes a la consulta.
     *
     * @param array $param Parámetros que se utilizarán durante la ejecución.
     *
     * @return array Conjunto de registros obtenidos.
     */
    public function all(array $param = []): array;

    /**
     * Obtiene el listado paginado de las tablas de la base de datos.
     *
     * @param int $page Número de página solicitada.
     * @param int $rows Cantidad de registros por página.
     *
     * @return Paginate Resultado paginado del listado de tablas.
     */
    public function show_tables(int $page = 1, int $rows = 200): Paginate;

    /**
     * Obtiene la sentencia SQL generada por la consulta actual.
     *
     * @return string Sentencia SQL generada.
     */
    public function get_query(): string;

    /**
     * Establece una consulta SQL personalizada.
     *
     * @param string $query Sentencia SQL que se utilizará como consulta.
     *
     * @return DB Instancia de DB asociada a la consulta.
     */
    public function query(string $query): DB;

    /**
     * Obtiene el último valor registrado para un campo.
     *
     * @param string $column Campo del que se obtendrá el último valor.
     * @param bool $test Indicador del modo de ejecución.
     *
     * @return string|array Resultado de la operación.
     */
    public function last(string $column, bool $test = false): string|array;

    /**
     * Obtiene el valor mínimo de un campo.
     *
     * @param string $field Campo sobre el que se realizará la operación.
     * @param bool $test Indicador del modo de ejecución.
     *
     * @return string|array Resultado de la operación.
     */
    public function min(string $field, bool $test = false): string|array;

    /**
     * Obtiene el valor máximo de un campo.
     *
     * @param string $field Campo sobre el que se realizará la operación.
     * @param bool $test Indicador del modo de ejecución.
     *
     * @return string|array Resultado de la operación.
     */
    public function max(string $field, bool $test = false): string|array;

    /**
     * Cuenta los registros correspondientes al campo especificado.
     *
     * @param string $field Campo que se utilizará en la operación de conteo.
     * @param bool $test Indicador del modo de ejecución.
     *
     * @return string|array Resultado de la operación.
     */
    public function count(string $field = "*", bool $test = false): string|array;

    /**
     * Establece los campos utilizados para ordenar los resultados.
     *
     * @param string ...$fields Campos que se utilizarán para ordenar.
     *
     * @return DB Instancia de DB para continuar construyendo la consulta.
     */
    public function order_by(string ...$fields): DB;

    /**
     * Establece el orden ascendente de los campos especificados.
     *
     * @param string ...$fields Campos que se utilizarán para ordenar.
     *
     * @return DB Instancia de DB para continuar construyendo la consulta.
     */
    public function asc(string ...$fields): DB;

    /**
     * Establece el orden descendente de los campos especificados.
     *
     * @param string ...$fields Campos que se utilizarán para ordenar.
     *
     * @return DB Instancia de DB para continuar construyendo la consulta.
     */
    public function desc(string ...$fields): DB;

    /**
     * Agrupa los resultados según los campos especificados.
     *
     * @param string ...$fields Campos que se utilizarán para agrupar.
     *
     * @return DB Instancia de DB para continuar construyendo la consulta.
     */
    public function group_by(string ...$fields): DB;

    /**
     * Obtiene la instancia PDO utilizada por la conexión.
     *
     * Permite acceder directamente a las funcionalidades nativas de PDO.
     *
     * @return PDO Instancia PDO de la conexión.
     */
    public function get_pdo(): PDO;
}
