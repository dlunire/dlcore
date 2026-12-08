<?php

declare(strict_types=1);

namespace DLCore\Core\Data\SQL;

/**
 * Representa el resultado de una consulta paginada.
 *
 * Encapsula los metadatos de paginación y los registros obtenidos durante la ejecución de una
 * consulta SQL.
 *
 * Sus propiedades son de solo lectura, por lo que los valores establecidos durante su construcción
 * no pueden modificarse posteriormente.
 *
 * @version 1.0.0
 * @package DLCore\Core\Data\SQL
 *
 * @property-read int $pages Cantidad total de páginas disponibles.
 * @property-read int $page Número de la página actual.
 * @property-read int $rows Cantidad de registros por página.
 * @property-read int $total Cantidad total de registros encontrados.
 * @property-read string $pagination Representación textual del estado de paginación.
 * @property-read array $register Registros obtenidos en la consulta actual.
 *
 * @author David E. Luna M <info@dlunire.dev>
 * @copyright 2026 David E. Luna M.
 *
 * @license AGPL-3.0-or-later
 * @copyright Copyright (c) 2026 DLUnire
 */
final class Paginate {

    /**
     * Construye una instancia con los metadatos y registros de paginación.
     *
     * El constructor es privado para centralizar la creación de instancias
     * mediante el método estático {@see Paginate::new()}.
     *
     * @param int $pages Cantidad total de páginas disponibles.
     * @param int $page Número de la página actual.
     * @param int $rows Cantidad de registros por página.
     * @param int $total Cantidad total de registros encontrados.
     * @param string $pagination Representación textual del estado de paginación.
     * @param array $register Registros obtenidos en la consulta actual.
     */
    private function __construct(
        public readonly int $pages,
        public readonly int $page,
        public readonly int $rows,
        public readonly int $total,
        public readonly string $pagination,
        public readonly array $register
    ) {
    }

    /**
     * Crea una instancia de los resultados de paginación.
     *
     * Permite construir el objeto proporcionando los metadatos y los registros obtenidos. Si
     * no se especifican argumentos, devuelve una representación de paginación vacía.
     *
     * @param int $pages Cantidad total de páginas disponibles.
     * @param int $page Número de la página actual.
     * @param int $rows Cantidad de registros por página.
     * @param int $total Cantidad total de registros encontrados.
     * @param string $pagination Representación textual del estado de paginación.
     * @param array $register Registros obtenidos en la consulta actual.
     *
     * @return self Nueva instancia de Paginate.
     */
    public static function new(
        int $pages = 1,
        int $page = 1,
        int $rows = 1,
        int $total = 0,
        string $pagination = "1 de 1",
        array $register = []
    ): self {
        return new self(
            pages: $pages,
            page: $page,
            rows: $rows,
            total: $total,
            pagination: $pagination,
            register: $register
        );
    }
}
