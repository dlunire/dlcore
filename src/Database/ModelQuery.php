<?php

declare(strict_types=1);

namespace DLCore\Database;

use DLCore\Config\DBConection;
use DLCore\Core\Data\SQL\Range;
use DLCore\Core\Data\SQL\Paginate;
use DLCore\Core\Data\SQL\Predicate;
use DLCore\Core\Enums\LogicalOperator;
use DLCore\Core\Interfaces\ModelQueryInterface;
use DLCore\Core\Interfaces\SymbolTable;
use PDO;

final class ModelQuery implements ModelQueryInterface, SymbolTable {

    protected static ?string $query = null;

    /**
     * Instancia PDO
     * 
     * @var PDO $pdo
     */
    private readonly PDO $pdo;

    private function __construct(
        private readonly DB $db
    ) {
        $this->pdo = DBConection::from()->get_pdo();
    }

    /**
     * Devuelve la instancia de DB
     * 
     * @param DB $db
     * @return ModelQuery
     */
    public static function new(DB $db): self {
        return new self(
            db: $db
        );
    }

    /** {@inheritDoc} */
    public function where(Predicate $predicate): DB {
        return $this->db->where(predicate: $predicate);
    }

    /** {@inheritDoc} */
    public function having(Predicate $predicate): DB {
        return $this->db->having($predicate);
    }

    public function get(array $param = []): array {
        return $this->db->get(param: $param);
    }

    /** {@inheritDoc} */
    public function first(array $param = []): array {
        return $this->db->first(param: $param);
    }

    /** {@inheritDoc} */
    public function select(string ...$fields): DB {
        return $this->db->select(...$fields);
    }

    /** {@inheritDoc} */
    public function create(array $fields, bool $test = false): string|bool {
        return $this->db->insert(
            fields: $fields,
            test: $test
        );
    }

    /** {@inheritDoc} */
    public function delete(Predicate $predicate, bool $test = false): string|bool {
        return $this->db->where(
            predicate: $predicate
        )->delete(
            test: $test
        );
    }

    /** {@inheritDoc} */
    public function update(Predicate $predicate, array $fields = [], bool $test = false): string|bool {
        return $this->db->where(
            predicate: $predicate
        )->update(
            fields: $fields,
            test: $test
        );
    }

    /** {@inheritDoc} */
    public function all(array $param = []): array {
        return $this->db->all(param: $param);
    }

    /** {@inheritDoc} */
    public function show_tables(int $page = 1, int $rows = 200): Paginate {
        return $this->db->show_tables(
            page: $page < 1 ? 1 : $page,
            rows: $rows < 1 ? 200 : $rows
        );
    }

    /** {@inheritDoc} */
    public function get_query(): string {
        return $this->db->get_query();
    }

    /** {@inheritDoc} */
    public function query(string $query): DB {
        self::$query = \trim($query);
        return $this->db;
    }

    /** {@inheritDoc} */
    public function last(string $column, bool $test = false): string|array {
        return $this->db->last(
            column: $column,
            test: $test
        );
    }

    /** {@inheritDoc} */
    public function min(string $field, bool $test = false): string|array {
        return $this->db->min(
            column: $field,
            test: $test
        );
    }

    /** {@inheritDoc} */
    public function max(string $field, bool $test = false): string|array {
        return $this->db->max(
            column: $field,
            test: $test
        );
    }

    /** {@inheritDoc} */
    public function count(string $field = "*", bool $test = false): string|array {
        return $this->db->count(
            column: $field,
            test: $test
        );
    }

    /** {@inheritDoc} */
    public function order_by(string ...$fields): DB {
        return $this->db->order_by(...$fields);
    }

    /** {@inheritDoc} */
    public function asc(string ...$fields): DB {
        return $this->db->order_by(...$fields)->asc();
    }

    /** {@inheritDoc} */
    public function desc(string ...$fields): DB {
        return $this->db->order_by(...$fields)->desc();
    }

    /** {@inheritDoc} */
    public function group_by(string ...$fields): DB {
        return $this->db->group_by(...$fields);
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

    public function between(string $field, Range $range, LogicalOperator $logical): DB {
        return $this->db->between(
            field: $field,
            range: $range,
            logical: $logical
        );
    }
}
