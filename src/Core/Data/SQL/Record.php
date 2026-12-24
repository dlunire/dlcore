<?php

declare(strict_types=1);

namespace DLCore\Core\Data\SQL;

/**
 * Representa un único registro devuelto por una consulta SQL.
 *
 * Envuelve una fila asociativa obtenida desde PDO y permite acceder a sus campos
 * mediante propiedades (`$record->field`) o recuperar el arreglo completo con
 * {@see self::to_array()}.
 *
 * Los valores se conservan tal como los entrega el controlador de base de datos:
 * no se validan ni se transforman. Su contenido es de solo lectura.
 *
 * @version 1.0.0
 * @package DLCore\Core\Data\SQL
 *
 * @author David E. Luna M <info@dlunire.dev>
 * @copyright 2026 David E. Luna M.
 *
 * @license AGPL-3.0-or-later
 * @since 3.0.0
 */
final class Record {

    /**
     * Construye un registro a partir de una fila asociativa obtenida de la base de datos.
     *
     * Esta clase está pensada para representar filas devueltas por PDO; no realiza
     * validaciones sobre los campos ni sobre los valores recibidos.
     *
     * @param array<string, mixed> $values Campos y valores de la fila, tal como los devuelve PDO.
     */
    public function __construct(
        private readonly array $values = [],
    ) {
    }

    /**
     * Devuelve el valor de un campo de la fila mediante acceso de propiedad.
     *
     * Si el campo no existe en la fila devuelve `null`.
     *
     * @param string $field Nombre del campo.
     * @return mixed Valor del campo o `null` si no existe.
     */
    public function __get(string $field): mixed {
        return $this->values[$field] ?? null;
    }

    /**
     * Devuelve la fila como arreglo asociativo.
     *
     * El arreglo conserva los nombres y valores originales entregados por PDO.
     *
     * @return array<string, mixed> Campos y valores de la fila.
     */
    public function to_array(): array {
        return $this->values;
    }
}
