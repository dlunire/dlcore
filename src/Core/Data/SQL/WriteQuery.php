<?php

declare(strict_types=1);

namespace DLCore\Core\Data\SQL;

/**
 * Representa el resultado de una operación de escritura SQL.
 *
 * Encapsula los datos de la operación, la cantidad de filas afectadas, el estado de
 * escritura y la sentencia SQL generada para procesos de inserción, actualización,
 * eliminación y reemplazo.
 *
 * Los datos se conservan para facilitar la depuración y el registro de la operación.
 *
 * Sus propiedades son de solo lectura, por lo que los valores establecidos durante
 * su construcción no pueden modificarse posteriormente.
 *
 * @version 1.0.0
 * @package DLCore\Core\Data\SQL
 *
 * @property-read array<string, mixed>|array<int, array<string, mixed>> $data Datos de la operación de escritura.
 * @property-read int $affected_rows Cantidad de filas afectadas por la operación.
 * @property-read bool $written Indica si la escritura se completó correctamente.
 * @property-read string|null $query Sentencia SQL preparada generada, o `null` si no se ha generado.
 *
 * @author David E. Luna M <info@dlunire.dev>
 * @copyright 2026 David E. Luna M.
 *
 * @license AGPL-3.0-or-later
 * @since 3.0.0
 */
final class WriteQuery {

    /**
     * Construye una instancia con los datos y el resultado de una operación de escritura.
     *
     * `$data` puede contener una única fila como arreglo asociativo (`campo => valor`) o
     * múltiples filas como una lista de arreglos asociativos.
     *
     * @param array<string, mixed>|array<int, array<string, mixed>> $data Datos de la consulta de inserción,
     *                                                                     actualización, eliminación o reemplazo.
     * @param int $affected_rows Cantidad de filas afectadas por la operación.
     * @param bool $written Indica si la escritura se completó correctamente.
     * @param string|null $query Sentencia SQL preparada generada, o `null` si no se ha generado.
     */
    public function __construct(
        public readonly array $data = [],
        public readonly int $affected_rows = 0,
        public readonly bool $written = false,
        public readonly ?string $query = null
    ) {
    }
}
