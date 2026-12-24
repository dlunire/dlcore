<?php

declare(strict_types=1);

namespace DLCore\Core\Data\SQL;

/**
 * Representa el resultado de una consulta de lectura SQL.
 *
 * Contiene las filas devueltas por la base de datos, normalizadas como objetos
 * {@see Record}, y opcionalmente la sentencia SQL que las generó.
 *
 * Las filas recibidas desde PDO se convierten en instancias de {@see Record}
 * durante la construcción. No se realizan validaciones sobre los datos, ya que
 * su origen es la propia base de datos.
 *
 * Sus propiedades son de solo lectura, por lo que los valores establecidos durante
 * su construcción no pueden modificarse posteriormente.
 *
 * @version 1.0.0
 * @package DLCore\Core\Data\SQL
 *
 * @property-read list<Record> $records Registros devueltos por la consulta.
 * @property-read string|null $query Sentencia SQL generada, o `null` si no se proporcionó.
 *
 * @author David E. Luna M <info@dlunire.dev>
 * @copyright 2026 David E. Luna M.
 *
 * @license AGPL-3.0-or-later
 * @since 3.0.0
 */
final class ReadQuery {

    /**
     * Registros devueltos por la consulta, en el mismo orden recibido desde PDO.
     *
     * @var list<Record> $records
     */
    public readonly array $records;

    /**
     * Construye el resultado de una consulta de lectura.
     *
     * Cada fila recibida se convierte en una instancia de {@see Record}. Se espera
     * que `$records` sea una lista de filas asociativas provenientes de PDO.
     *
     * @param array<int, array<string, mixed>> $records Filas devueltas por PDO; cada elemento es un arreglo asociativo `campo => valor`.
     * @param string|null $query Sentencia SQL generada, o `null` si no se proporcionó.
     */
    public function __construct(
        array $records = [],
        public readonly ?string $query = null
    ) {
        $this->load_data($records);
    }

    /**
     * Convierte las filas obtenidas desde PDO en objetos {@see Record}.
     *
     * @param array<int, array<string, mixed>> $records Filas asociativas devueltas por PDO.
     * @return void
     */
    private function load_data(array $records): void {
        /** @var list<Record> $processed_records */
        $processed_records = [];

        foreach ($records as $record) {
            $processed_records[] = new Record($record);
        }

        $this->records = $processed_records;
    }
}
