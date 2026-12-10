<?php

declare(strict_types=1);

namespace DLCore\Database;

use DLCore\Core\Data\SQL\Paginate;
use DLCore\Core\Data\SQL\Predicate;
use DLCore\Core\Interfaces\SymbolTable;

final class ModelQuery implements SymbolTable {

    protected static ?string $query = null;

    private function __construct(
        private readonly DB $db
    ) {
    }

    public static function new(DB $db): static {
        return new static($db);
    }

    public function where(Predicate $predicate): DB {
        return $this->db->where(predicate: $predicate);
    }

    public function having(Predicate $predicate): DB {
        return $this->db->having($predicate);
    }

    public function get(array $param = []): array {
        return $this->db->get(param: $param);
    }

    public function first(array $param = []): array {
        return $this->db->first(param: $param);
    }

    public function select(string ...$fields): DB {
        return $this->db->select(...$fields);
    }

    public function create(array $fields, bool $test = false): string|bool {
        return $this->db->insert(
            fields: $fields,
            test: $test
        );
    }

    public function delete(Predicate $predicate, bool $test = false): string|bool {
        return $this->db->where(
            predicate: $predicate
        )->delete(
            test: $test
        );
    }

    public function update(Predicate $predicate, array $fields = [], bool $test = false): string|bool {
        return $this->db->where(
            predicate: $predicate
        )->update(
            fields: $fields,
            test: $test
        );
    }

    public function all(array $param = []): array {
        return $this->db->all(param: $param);
    }

    public function show_tables(int $page = 1, int $rows = 200): Paginate {
        return $this->db->show_tables(
            page: $page < 1 ? 1 : $page,
            rows: $rows < 1 ? 200 : $rows
        );
    }

    public function get_query(): string {
        return $this->db->get_query();
    }

    public function query(string $query): DB {
        self::$query = \trim($query);
        return $this->db;
    }

    public function last(string $column, bool $test = false): string|array {
        return $this->db->last(
            column: $column,
            test: $test
        );
    }

    public function min(string $field, bool $test = false): string|array {
        return $this->db->min(
            column: $field,
            test: $test
        );
    }

    public function max(string $field, bool $test = false): string|array {
        return $this->db->max(
            column: $field,
            test: $test
        );
    }

    public function count(string $field = "*", bool $test = false): string|array {
        return $this->db->count(
            column: $field,
            test: $test
        );
    }

    public function order_by(string ...$fields): DB {
        return $this->db->order_by(...$fields);
    }

    public function asc(string ...$fields): DB {
        return $this->db->order_by(...$fields)->asc();
    }

    public function desc(string ...$fields): DB {
        return $this->db->order_by(...$fields)->desc();
    }

    public function group_by(string ...$fields): DB {
        return $this->db->group_by(...$fields);
    }
}
