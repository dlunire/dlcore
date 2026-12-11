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

namespace DLCore\Config;

use DLCore\Core\Enums\Drive;
use DLCore\Core\Parsers\Slug\Path;
use DLRoute\Requests\DLOutput;
use DomainException;
use Error;
use Exception;
use InvalidArgumentException;
use PDO;
use PDOException;

/**
 * DBManager
 *
 * Gestiona la configuración y administración de conexiones a bases de datos
 * mediante PDO, proporcionando mecanismos para construir DSN, establecer
 * conexiones, configurar zonas horarias, adaptar identificadores SQL y
 * gestionar excepciones relacionadas con la capa de persistencia.
 *
 * Admite los motores de base de datos contemplados por el enumerador Drive.
 *
 * @package DLCore\Config
 *
 * @version 0.0.1
 *
 * @license AGPL-3.0-or-later
 *
 * @author David E Luna M
 *
 * @copyright Copyright (c) 2026 David E Luna M
 *
 * @property-read PDO $pdo Conexión PDO inicializada.
 *
 * @method void load_pdo(string $timezone = '+00:00') Inicializa la conexión PDO.
 * @method void set_timezone(Drive $drive, PDO &$pdo, string $timezone = '+00:00') Configura la zona horaria del motor.
 * @method void exception(PDOException|Exception|Error $error, bool $mail = false) Gestiona errores de la capa de persistencia.
 * @method string get_dsn(Drive $drive = Drive::MySQL) Construye el DSN correspondiente al motor seleccionado.
 * @method string get_sqlite_dsn(string $database) Construye el DSN de una base de datos SQLite.
 * @method string get_field(string $field) Adapta un identificador SQL al formato del motor.
 */
trait DatabaseManager {

    use DLEnvironment;

    /**
     * Conexión activa con la base de datos.
     *
     * Almacena la instancia de PDO utilizada para ejecutar las consultas SQL.
     *
     * @var PDO $pdo
     */
    protected readonly PDO $pdo;

    /**
     * Zona horaria que será implementada solamente para SQLite.
     * 
     * @var non-empty-string $timezone
     */
    protected static string $timezone = "+00:00";

    /**
     * Inicializa la conexión PDO utilizando las credenciales configuradas y el motor de base de
     * datos correspondiente.
     *
     * Configura los atributos de PDO para habilitar el manejo de excepciones, desactivar la emulación de
     * consultas preparadas y establecer el modo de obtención de resultados como arreglos asociativos.
     *
     * También establece la zona horaria de la conexión según el motor utilizado.
     *
     * @param string $timezone Zona horaria de la conexión. Por defecto, '+00:00'.
     *
     * @return void
     *
     * @throws PDOException Si ocurre un error durante la creación o configuración de la conexión.
     */
    public function load_pdo(string $timezone = '+00:00'): void {

        /**
         * Credenciales de conexión necesarias para establecer la conexión
         * con el servidor de base de datos.
         *
         * @var Credentials $credentials
         */
        $credentials = $this->get_credentials();

        /**
         * Nombre de usuario utilizado para autenticar la conexión.
         *
         * @var string $username
         */
        $username = $credentials->get_username();

        /**
         * Contraseña utilizada para autenticar la conexión.
         *
         * @var string $password
         */
        $password = $credentials->get_password();

        /**
         * Identificador textual del motor de base de datos configurado.
         *
         * @var string $drive_string
         */
        $drive_string = $credentials->get_drive();

        /**
         * Controlador de base de datos reconocido a partir de su identificador.
         *
         * @var Drive|null $drive
         */
        $drive = Drive::tryFrom($credentials->get_drive());

        if ($drive === null) {
            throw new DomainException(
                message: \trim($drive_string) === ''
                    ? "La configuración «DL_DATABASE_DRIVE» es obligatoria y no puede estar vacía. Se recibió una cadena sin contenido."
                    : "El motor de base de datos «{$drive_string}» no está soportado.",
                code: 500
            );
        }

        /**
         * Data Source Name correspondiente al controlador seleccionado.
         *
         * @var string $dsn
         */
        $dsn = $this->get_dsn(drive: $drive);

        /**
         * Opciones de configuración de la conexión PDO.
         *
         * Establece el modo de gestión de errores mediante excepciones,
         * deshabilita las preparaciones emuladas y configura el modo de
         * recuperación asociativo para los resultados de las consultas.
         *
         * @var array<int, mixed> $options
         */
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];

        /**
         * Configura la zona horaria de la conexión según el motor de base de datos.
         *
         * Ejecuta la instrucción correspondiente para establecer la zona horaria en PostgreSQL, MySQL o
         * MariaDB. Para SQLite, almacena el valor en la propiedad estática $timezone, ya que este motor
         * no dispone de una configuración de zona horaria equivalente a nivel de conexión.
         *
         * @param Drive $drive Motor de base de datos utilizado por la conexión.
         * @param PDO &$pdo Referencia a la conexión PDO que recibirá la configuración.
         * @param string $timezone Zona horaria que se establecerá. Por defecto, '+00:00'.
         *
         * @return void
         *
         * @throws PDOException Si ocurre un error al ejecutar la instrucción SQL.
         */
        $pdo = ($drive === Drive::SQLite)
            ? new PDO($dsn, null, null, $options)
            : new PDO($dsn, $username, $password, $options);

        $this->set_timezone(
            drive: $drive,
            pdo: $pdo,
            timezone: $timezone
        );

        $this->pdo = $pdo;
    }

    /**
     * Configura la zona horaria de la sesión de base de datos.
     *
     * Ejecuta la instrucción SQL correspondiente al motor seleccionado
     * para establecer la zona horaria de la conexión PDO activa.
     *
     * La instrucción utilizada depende del controlador:
     *
     * - MySQL y MariaDB: utiliza `SET time_zone`.
     * - PostgreSQL: utiliza `SET TIME ZONE`.
     *
     * Para los controladores que no requieren o no implementan esta
     * configuración mediante las instrucciones contempladas, no se
     * ejecuta ninguna operación.
     *
     * @param Drive $drive Controlador del motor de base de datos.
     * @param PDO &$pdo Referencia a la conexión PDO activa.
     * @param string $timezone Zona horaria que se establecerá en la sesión.
     *                         Por defecto, utiliza `+00:00`.
     *
     * @return void
     */
    private function set_timezone(Drive $drive, PDO &$pdo, string $timezone = '+00:00'): void {

        switch ($drive->value) {
            case 'pgsql':
                $pdo->exec("SET TIME ZONE INTERVAL '{$timezone}' HOUR TO MINUTE");
                break;

            case 'mysql':
            case 'mariadb':
                $pdo->exec("SET time_zone = '{$timezone}'");
                break;

            case 'sqlite':
                static::$timezone = $timezone;
                break;
        }
    }

    /**
     * Gestiona excepciones y errores producidos durante las operaciones de la capa de persistencia.
     *
     * Genera una respuesta HTTP con código 500 y contenido JSON. En entorno de producción, registra el
     * error mediante el sistema de logs y finaliza la ejecución. En otros entornos, genera la respuesta
     * de error mediante Output.
     *
     * Permite habilitar el envío de información por correo mediante el parámetro correspondiente.
     *
     * @param PDOException|Exception|Error $error Excepción o error que será gestionado.
     * @param bool $mail Determina si se habilita el envío de información por correo. Por defecto, false.
     *
     * @return void
     */
    protected function exception(PDOException|Exception|Error $error, bool $mail = false): void {
        header('Content-Type: application/json; charset=utf8', true, 500);

        /**
         * Credenciales y parámetros de configuración del entorno.
         *
         * @var Credentials $credentials
         */
        $credentials = $this->get_credentials();

        /**
         * Indica si la aplicación se encuentra en modo de producción.
         *
         * @var bool $is_producton
         */
        $is_producton = $credentials->is_production();

        /**
         * Mensaje principal asociado al contexto del error.
         *
         * @var string $message
         */
        $message = $mail
            ? "Error en el envío del correo electrónico"
            : "Error en la base de datos";

        /**
         * Estructura de datos que contiene el estado y los detalles del error.
         *
         * @var array{
         *     status: bool,
         *     error: string,
         *     details: PDOException|Exception|Error
         * } $error
         */
        $error = [
            "status" => false,
            "error" => $message,
            "details" => $error
        ];

        if ($is_producton) {
            echo "Error 500";
            Logs::save('database.json', $error);
            exit;
        }

        echo DLOutput::get_json($error, true);
        exit;
    }

    /**
     * Construye la cadena de conexión (DSN) correspondiente al motor de base de datos seleccionado.
     *
     * Obtiene las credenciales de conexión y genera el DSN con los parámetros específicos de cada motor,
     * incluyendo el nombre de la base de datos, el servidor, el puerto y las opciones de conexión aplicables.
     *
     * Para SQLite, delega la construcción del DSN en get_sqlite_dsn().
     *
     * @param Drive $drive Motor de base de datos utilizado. Por defecto, Drive::MySQL.
     *
     * @return string Cadena DSN correspondiente al motor seleccionado.
     */
    private function get_dsn(Drive $drive = Drive::MySQL): string {

        /**
         * Credenciales necesarias para generar el DSN de conexión.
         *
         * Incluyen el nombre de la base de datos, el host, el puerto,
         * el conjunto de caracteres y la intercalación.
         *
         * @var Credentials $credentials
         */
        $credentials = $this->get_credentials();

        /**
         * Nombre de la base de datos a la que se establecerá la conexión.
         *
         * @var string $database
         */
        $database = $credentials->get_database();

        /**
         * Dirección del servidor de base de datos.
         *
         * @var string $host
         */
        $host = $credentials->get_host();

        /**
         * Puerto de conexión al servidor de base de datos.
         *
         * @var int $port
         */
        $port = $credentials->get_port();

        /**
         * Conjunto de caracteres utilizado por la conexión.
         *
         * @var string $charset
         */
        $charset = $credentials->get_charset();

        /**
         * Intercalación utilizada por la conexión.
         *
         * @var string $collation
         */
        $collation = $credentials->get_collation();

        $database = \trim($database);
        $database = \trim($database, "\/\\");

        /**
         * DSN correspondiente a los motores MySQL y MariaDB.
         *
         * @var string $mysql
         */
        $mysql = "mysql:dbname={$database};host={$host};port={$port};charset={$charset};collation={$collation}";

        /**
         * DSN generado de acuerdo con el controlador seleccionado.
         *
         * @var string $dsn
         */
        $dsn = match ($drive->value) {
            "mysql", "mariadb" => $mysql,
            "pgsql" => "pgsql:dbname={$database};host={$host};port={$port}",
            "sqlite", "sqlite3" => $this->get_sqlite_dsn(database: $database)
        };

        return $dsn;
    }

    /**
     * Construye la cadena de conexión (DSN) para una base de datos SQLite.
     *
     * Determina el nombre del archivo de base de datos y establece su ubicación dentro del directorio de
     * almacenamiento correspondiente.
     *
     * Si no se proporciona un nombre de base de datos, utiliza 'default'.
     * 
     * También garantiza la existencia del directorio contenedor y resuelve la ruta del archivo
     * antes de construir el DSN.
     *
     * @param string $database Nombre de la base de datos SQLite.
     *
     * @return string DSN correspondiente al archivo de base de datos SQLite.
     */
    private function get_sqlite_dsn(string $database): string {

        if (trim($database) === '') {
            $database = "default";
        }

        /**
         * Ruta relativa del archivo de base de datos SQLite.
         *
         * @var non-empty-string $relative_db
         */
        $relative_db = "/db/{$database}.sqlite";

        Path::ensure_container_dir($relative_db);

        /**
         * Ruta resuelta del archivo de base de datos SQLite.
         *
         * @var non-empty-string $db
         */
        $db = Path::resolve($relative_db);

        return "sqlite:{$db}";
    }

    /**
     * Valida y adapta un identificador SQL a la sintaxis correspondiente al motor de base de datos seleccionado.
     *
     * Elimina los espacios en blanco al inicio y al final del identificador, comprueba que no esté vacío y
     * aplica los delimitadores de identificadores utilizados por cada motor:
     *
     * - MySQL y MariaDB: acentos graves (`).
     * - PostgreSQL y SQLite: comillas dobles (").
     *
     * @param string $field Identificador SQL que será validado y adaptado.
     *
     * @return string Identificador SQL delimitado según el motor de base de datos.
     *
     * @throws InvalidArgumentException Si el identificador está vacío.
     */
    protected function get_field(string $field): string {
        $field = \trim($field);

        if ($field === '') {
            throw new InvalidArgumentException("El campo «\$field» es requerido");
        }

        /**
         * Credenciales y parámetros de configuración del entorno.
         *
         * @var Credentials $credentials
         */
        $credentials = $this->get_credentials();

        /**
         * Identificador textual del motor de base de datos configurado.
         *
         * @var string $drive_string
         */
        $drive_string = $credentials->get_drive();

        /**
         * Controlador reconocido a partir de su identificador textual.
         *
         * @var Drive|null $drive
         */
        $drive = Drive::tryFrom($drive_string);

        if ($drive === null) {
            throw new DomainException(
                message: \trim($drive_string) === ''
                    ? "La configuración «DL_DATABASE_DRIVE» es obligatoria y no puede estar vacía. Se recibió una cadena sin contenido."
                    : "El motor de base de datos «{$drive_string}» no está soportado.",
                code: 500
            );
        }

        /**
         * Identificador SQL delimitado de acuerdo con el motor seleccionado.
         *
         * @var string $new_field
         */
        $new_field = match ($drive->value) {
            "mariadb", "mysql" => "`{$field}`",
            "pgsql", "sqlite", "sqlite3" => "\"{$field}\"",
            default => "`{$field}`",
        };

        return $new_field;
    }

    /**
     * Obtiene la instancia PDO utilizada por la conexión.
     *
     * Permite acceder directamente a la instancia PDO para ejecutar operaciones que requieran
     * funcionalidades nativas del controlador.
     *
     * @return PDO Instancia activa de PDO.
     */
    public function get_pdo(): PDO {
        return $this->pdo;
    }
}
