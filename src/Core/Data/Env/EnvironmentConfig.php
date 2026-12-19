<?php

/**
 * Copyright (c) 2026 DLUnire
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published
 * by the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

declare(strict_types=1);

namespace DLCore\Core\Data\Env;

use DLCore\Core\Enums\Drive;

/**
 * Configuración tipada e inmutable de la aplicación.
 *
 * Objeto de valor cuyas propiedades corresponden, una a una, con las variables
 * definidas en `.env/dlunire.type`. Se construye una sola vez durante el
 * arranque (boot) y se inyecta donde se necesite.
 *
 * Todas las propiedades son `readonly`: cualquier intento de reasignarlas
 * después de construir el objeto lanza un `\Error`.
 *
 * El constructor no lee el archivo de entorno ni valida los valores; solo los
 * recibe y los expone con su tipo nativo de PHP.
 *
 * Sintaxis del archivo de entorno: `NOMBRE: tipo = valor`. Las líneas que
 * inician con `#` son comentarios. Los valores `string` van entre comillas;
 * los de tipo `email` y `uuid` van sin comillas para que puedan validarse.
 *
 * Archivo de entorno de ejemplo (`.env/dlunire.type`):
 *
 * ```dluniretype
 * DL_PRODUCTION: boolean = false
 *
 * DL_DATABASE_HOST: string = "localhost"
 * DL_DATABASE_PORT: integer = 3306
 * DL_DATABASE_USER: string = "usuario"
 * DL_DATABASE_PASSWORD: string = "secreto"
 * DL_DATABASE_NAME: string = "mi_bd"
 * DL_DATABASE_CHARSET: string = "utf8"
 * DL_DATABASE_COLLATION: string = "utf8_general_ci"
 * DL_DATABASE_DRIVE: string = "mysql"
 * DL_PREFIX: string = "dl_"
 *
 * MAIL_HOST: string = "smtp.ejemplo.com"
 * MAIL_USERNAME: email = no-reply@ejemplo.com
 * MAIL_PASSWORD: string = "clave"
 * MAIL_PORT: integer = 465
 * MAIL_COMPANY_NAME: string = "Mi Empresa"
 * MAIL_CONTACT: email = contacto@ejemplo.com
 * ```
 *
 * Uso con argumentos nombrados (los omitidos toman su valor por defecto):
 *
 * ```
 * <?php
 * $settings = new Settings(
 *     production: true,
 *     host: 'db.ejemplo.com',
 *     username: 'usuario',
 *     password: 'secreto',
 *     database: 'mi_bd',
 *     drive: Drive::MariaDB,
 *     prefix: 'dl_'
 * );
 *
 * if ($settings->production) {
 *     // Comportamiento exclusivo de producción
 * }
 * ```
 *
 * @package DLCore\Core\Data\Env
 * @author David E Luna M <info@dlunire.dev>
 * @copyright 2026 DLUnire
 * @license AGPL-3.0-or-later
 */
final class EnvironmentConfig {
    /**
     * Las variables de correo son opcionales: valen `null` si no se definen.
     *
     * @param bool        $production        `DL_PRODUCTION`. Modo producción (`true`) o desarrollo (`false`).
     * @param string      $host              `DL_DATABASE_HOST`. Servidor de base de datos.
     * @param int         $port              `DL_DATABASE_PORT`. Puerto del motor de base de datos.
     * @param string      $username          `DL_DATABASE_USER`. Usuario de la base de datos.
     * @param string      $password          `DL_DATABASE_PASSWORD`. Contraseña de la base de datos.
     * @param string      $database          `DL_DATABASE_NAME`. Nombre de la base de datos.
     * @param string      $charset           `DL_DATABASE_CHARSET`. Codificación de caracteres.
     * @param string      $collation         `DL_DATABASE_COLLATION`. Reglas de comparación y orden.
     * @param Drive       $drive             `DL_DATABASE_DRIVE`. Motor de base de datos.
     * @param string      $prefix            `DL_PREFIX`. Prefijo de las tablas; vacío si no se usa.
     * @param string|null $mail_host         `MAIL_HOST`. Servidor SMTP.
     * @param string|null $mail_username     `MAIL_USERNAME`. Usuario SMTP (correo remitente).
     * @param string|null $mail_password     `MAIL_PASSWORD`. Contraseña SMTP.
     * @param int|null    $mail_port         `MAIL_PORT`. Puerto SMTP: 465 (TLS implícito) o 587 (STARTTLS).
     * @param string|null $mail_company_name `MAIL_COMPANY_NAME`. Nombre de la empresa o marca.
     * @param string|null $mail_contact      `MAIL_CONTACT`. Correo de contacto para respuestas.
     */
    public function __construct(
        public readonly bool $production = false,
        public readonly string $host = 'localhost',
        public readonly int $port = 3306,
        public readonly string $username = 'default_user',
        public readonly string $password = '',
        public readonly string $database = 'default_database',
        public readonly string $charset = 'utf8',
        public readonly string $collation = 'utf8_general_ci',
        public readonly Drive $drive = Drive::MySQL,
        public readonly string $prefix = '',
        public readonly ?string $mail_host = null,
        public readonly ?string $mail_username = null,
        public readonly ?string $mail_password = null,
        public readonly ?int $mail_port = null,
        public readonly ?string $mail_company_name = null,
        public readonly ?string $mail_contact = null
    ) {
    }
}
