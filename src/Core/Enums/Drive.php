<?php

declare(strict_types=1);

namespace DLCore\Core\Enums;

/**
 * Enumeración de los motores de bases de datos compatibles con DLCore.
 *
 * Define los identificadores de los controladores de conexión utilizados
 * para reconocer y seleccionar el motor de base de datos correspondiente.
 * Cada caso contiene el identificador de cadena asociado al controlador.
 *
 * @package DLCore\Core\Enums
 * @version v0.0.1
 *
 * @license AGPL-3.0-or-later
 * @author David E. Luna M. <info2dlunire.dev>
 * @copyright 2026 David E. Luna M.
 *
 * @copyright 2026 DLUnire
 */
enum Drive: string {

    /**
     * Motor de base de datos MySQL.
     *
     * @var string
     */
    case MySQL = "mysql";

    /**
     * Motor de base de datos MariaDB.
     *
     * @var string
     */
    case MariaDB = "mariadb";

    /**
     * Motor de base de datos SQLite.
     *
     * @var string
     */
    case SQLite = "sqlite";

    /**
     * Motor de base de datos PostgreSQL.
     *
     * Utiliza el identificador `pgsql` para reconocer el controlador
     * correspondiente.
     *
     * @var string
     */
    case PostgreSQL = "pgsql";
}
