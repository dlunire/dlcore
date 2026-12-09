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
 * Centraliza las operaciones de configuración y conexión con los motores
 * de bases de datos utilizados por DLCore.
 *
 * Este trait proporciona los mecanismos necesarios para recuperar las
 * credenciales de conexión, identificar el controlador configurado,
 * generar los Data Source Names (DSN) y establecer conexiones mediante PDO.
 *
 * También incorpora funcionalidades para configurar la zona horaria de
 * las sesiones de base de datos, formatear identificadores SQL según el
 * motor seleccionado y gestionar los errores producidos durante las
 * operaciones de conexión y acceso a la base de datos.
 *
 * Integra {@see DLEnvironment} para acceder a las variables de entorno
 * y obtener los parámetros de configuración necesarios.
 *
 * @package DLCore\Config
 * @version v0.0.1
 *
 * @license AGPL-3.0-or-later
 * @author David E Luna M <info@dlunire.dev>
 *
 * @copyright Copyright (C) 2026 David E Luna M
 */
trait DLConfig {

    use DLEnvironment;

    /**
     * Zona horaria que será implementada solamente para SQLite.
     * 
     * @var non-empty-string $timezone
     */
    protected static string $timezone = "+00:00";

    /**
     * Obtiene una conexión PDO con el motor de base de datos configurado.
     *
     * Recupera las credenciales de conexión e identifica el controlador
     * mediante {@see Drive}. A partir de este, genera el DSN correspondiente
     * y establece una conexión utilizando PDO.
     *
     * Configura PDO para utilizar el modo de excepciones ante errores,
     * deshabilita las preparaciones emuladas y establece el modo de
     * recuperación asociativo como formato predeterminado para los
     * resultados de las consultas.
     *
     * Cuando el controlador seleccionado es SQLite, establece la conexión
     * sin proporcionar credenciales de usuario ni contraseña. Para los
     * demás motores, utiliza las credenciales recuperadas de la configuración.
     *
     * Una vez establecida la conexión, configura la zona horaria de la sesión
     * mediante {@see self::set_timezone()}.
     *
     * @param string $timezone Zona horaria que se establecerá en la sesión
     *                         de la base de datos. Por defecto, utiliza
     *                         `+00:00`.
     *
     * @return PDO Instancia de la conexión establecida con el motor de
     *             base de datos.
     *
     * @throws DomainException Si el controlador configurado está vacío o
     *                         no pertenece a los motores admitidos.
     * @throws PDOException Si se produce un error durante el establecimiento
     *                      de la conexión o la configuración de PDO.
     */
    public function get_pdo(string $timezone = '+00:00'): PDO {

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
         * Instancia de la conexión PDO establecida con el motor seleccionado.
         *
         * SQLite utiliza una conexión sin credenciales de autenticación,
         * mientras que los demás controladores reciben el usuario y la
         * contraseña configurados.
         *
         * @var PDO $pdo
         */
        $pdo = ($drive === Drive::SQLite)
            ? new PDO($dsn, null, null, $options)
            : new PDO($dsn, $username, $password, $options);

        $this->set_timezone(
            drive: $drive,
            pdo: $pdo,
            timezone: $timezone
        );

        return $pdo;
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
                self::$timezone = $timezone;
                break;
        }
    }

    /**
     * Gestiona los errores producidos durante las operaciones de base de datos y el envío de correo electrónico.
     *
     * Construye una respuesta de error en formato JSON y establece el código de estado HTTP 500.
     *
     * El mensaje principal depende del contexto indicado mediante `$mail`:
     *
     * - `true`: identifica el error como un problema durante el envío de correo electrónico.
     * - `false`: identifica el error como un problema relacionado con las operaciones de base de datos.
     *
     * El comportamiento de la respuesta depende del entorno de ejecución.
     *
     * En producción, devuelve un mensaje genérico para evitar exponer información interna, registra los detalles
     * del error mediante {@see Logs::save()} y finaliza la ejecución.
     *
     * Fuera de producción, incluye los detalles del error en la respuesta JSON para facilitar las tareas de
     * diagnóstico y depuración.
     *
     * @param PDOException|Exception|Error $error Excepción o error capturado.
     * @param bool $mail Indica si el error corresponde al envío de correo electrónico. Por defecto, `false`.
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
     * Genera el Data Source Name (DSN) correspondiente al motor de base de datos seleccionado.
     *
     * Recupera las credenciales de conexión y construye la cadena DSN requerida por PDO de acuerdo con
     * el controlador especificado mediante {@see Drive}.
     *
     * La generación del DSN depende del motor seleccionado:
     *
     * - MySQL y MariaDB: incluye el nombre de la base de datos, el host, el puerto, el conjunto de caracteres
     *   y la intercalación.
     * - PostgreSQL: incluye el nombre de la base de datos, el host y el puerto.
     * - SQLite: delega la generación de la cadena DSN en {@see self::get_sqlite_dsn()}.
     *
     * Antes de construir el DSN, normaliza el nombre de la base de datos eliminando los espacios y los
     * separadores de directorio situados en sus extremos.
     *
     * @param Drive $drive Motor de base de datos para el que se generará
     *                     el DSN. Por defecto, utiliza {@see Drive::MySQL}.
     *
     * @return string DSN correspondiente al controlador seleccionado.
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
     * Genera el Data Source Name (DSN) correspondiente a una base de datos SQLite.
     *
     * Construye la ruta de almacenamiento de la base de datos y garantiza la existencia del directorio
     * contenedor mediante {@see Path::ensure_container_dir()}.
     *
     * Si el nombre de la base de datos está vacío o contiene únicamente espacios, utiliza `default` como
     * nombre predeterminado.
     *
     * Posteriormente, resuelve la ruta del archivo mediante {@see Path::resolve()} y construye la cadena
     * DSN requerida por PDO para establecer la conexión con SQLite.
     *
     * El archivo de base de datos utiliza la extensión `.sqlite` y se almacena dentro del directorio `/db`.
     *
     * @param string $database Nombre de la base de datos sin extensión.
     *
     * @return string DSN de SQLite en formato `sqlite:/ruta/a/la/base_de_datos.sqlite`.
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
     * Formatea un identificador SQL de acuerdo con el motor de base
     * de datos configurado.
     *
     * Aplica el delimitador de identificadores correspondiente al
     * controlador seleccionado, permitiendo utilizar nombres de campos
     * que puedan coincidir con palabras reservadas del motor.
     *
     * El formato aplicado depende del controlador:
     *
     * - MySQL y MariaDB: utiliza comillas invertidas (`` ` ``).
     * - PostgreSQL y SQLite: utiliza comillas dobles (`"`).
     *
     * Antes de aplicar el formato, elimina los espacios en blanco
     * situados al principio y al final del identificador.
     *
     * @param string $field Identificador SQL que se desea formatear.
     *
     * @return string Identificador SQL delimitado según el motor seleccionado.
     *
     * @throws InvalidArgumentException Si el identificador está vacío.
     * @throws DomainException Si el controlador configurado está vacío
     *                         o no pertenece a los motores admitidos.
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
}
