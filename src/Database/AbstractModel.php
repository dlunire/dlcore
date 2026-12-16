<?php

declare(strict_types=1);

namespace DLCore\Database;

use DLCore\Core\Data\SQL\Paginate;
use DLCore\Core\Data\SQL\Range;
use DLCore\Core\Data\SQL\Predicate;
use DLCore\Core\Enums\LogicalOperator;
use DLCore\Core\Interfaces\SymbolTable;

abstract class AbstractModel implements SymbolTable {

    protected static ?string $query = null;

    protected function __construct(
        private ?string $table_name = null
    ) {
    }

    /**
     * El objetivo de esto es instanciar esta claes por medio de una llamada de métodos estáticos.
     * 
     * @param mixed $method_name Nombre del método a ser ejecutado cuanod se intente llamarse
     *              como estático.
     * 
     * @param mixed $method_arguments Argumentos del método que ha sido previamente llamado
     * @return mixed
     */
    public static function __callStatic($method_name, $method_arguments): mixed {
        $instance = new static();
        return $instance->{$method_name}(...$method_arguments);
    }

    protected function set_table(string $table): void {
        $this->table_name = $table;
    }

    public function where(Predicate $predicate): DB {
        $db = ModelQuery::new(
            db: DB::get_instance()->from(table: $this->table_name)
        )->where(
            predicate: $predicate
        );

        return $db;
    }

    private function having(Predicate $predicate): DB {
        return ModelQuery::new(
            db: DB::new()->from(table: $this->table_name)
        )->having(
            predicate: $predicate
        );
    }

    private function get(array $params = []): array {
        return ModelQuery::new(
            db: DB::new()->from(table: $this->table_name)
        )->get(
            param: $params
        );
    }

    private function first(array $params = []): array {
        return ModelQuery::new(
            db: DB::new()->from(table: $this->table_name)
        )->first(
            param: $params
        );
    }

    private function select(string ...$fields): DB {
        return ModelQuery::new(
            db: DB::new()->from(table: $this->table_name)
        )->select(...$fields);
    }

    private function create(array $fields): bool {
        return ModelQuery::new(
            db: DB::new()->from(table: $this->table_name)
        )->create(
            fields: $fields,
            test: false
        );
    }

    private function delete(Predicate $predicate): bool {
        return ModelQuery::new(
            db: DB::new()->from(table: $this->table_name)
        )->where(
            predicate: $predicate
        )->delete(test: false);
    }

    private function update(Predicate $predicate, array $fields = []): bool {
        return DB::new()->from(table: $this->table_name)
            ->where(predicate: $predicate)
            ->update(
                fields: $fields
            );
    }

    private function all(array $params = []): array {
        return DB::new()->from(table: $this->table_name)
            ->all(param: $params);
    }

    private function show_tables(int $page = 1, int $rows = 200): Paginate {
        return DB::new()->show_tables(
            page: $page < 1 ? 1 : $page,
            rows: $rows < 1 ? 200 : $rows
        );
    }

    private function query(string $query): DB {
        return DB::new()->from(table: $this->table_name)
            ->query(query: $query);
    }

    /**
     * Probando la documentación en la tabla.
     * 
     * @param string $field Campo a ser evaluado.
     * @param Range $range Rango de valores
     * @param LogicalOperator $logical Operador lógico en un encadenamiento.
     * @return DB
     * 
     */
    private function between(string $field, Range $range, LogicalOperator $logical = LogicalOperator::AND): DB {
        return ModelQuery::new(db: DB::new()->from($this->table_name ?? ''))
            ->between(
                field: $field,
                range: $range,
                logical: $logical
            );
    }

    private function last(string $column): array {
        return DB::new()->from(table: $this->table_name)
            ->last(
                column: $column,
                test: false
            );
    }

    private function min(string $field): array {
        return DB::new()->from(table: $this->table_name)
            ->min(
                column: $field,
                test: false
            );
    }

    private function max(string $field): array {
        return DB::new()->from(table: $this->table_name)
            ->max(
                column: $field,
                test: false
            );
    }

    private function count(string $field = "*"): array {
        return DB::new()->from(table: $this->table_name)
            ->count(column: $field, test: false);
    }

    private function group_by(string ...$fields): DB {
        return DB::new()->from(table: $this->table_name)
            ->group_by(...$fields);
    }

    private function paginate(int $page, int $rows): Paginate {
        return DB::new()->from(table: $this->table_name)
            ->paginate(
                page: $page,
                rows: $rows
            );
    }

    private function where_in(string $field, array $values): DB {
        return DB::new()->from(table: $this->table_name)
            ->where_in(
                field: $field,
                values: $values
            );
    }

    private function order_by(string ...$fields): DB {
        return DB::new()->from(table: $this->table_name)
            ->order_by(...$fields);
    }

    private function asc(string ...$fields): DB {
        return DB::new()->from(table: $this->table_name)
            ->order_by(...$fields)->asc();
    }

    private function desc(string ...$fields): DB {
        return DB::new()->from(table: $this->table_name)
            ->order_by(...$fields)->desc();
    }

    private function set_params(string $key, string $value): DB {
        return DB::new()->from(table: $this->table_name)
            ->set_params(
                key: $key,
                value: $value
            );
    }

    private function fields_is_null(string $field): DB {
        return DB::new()->from(table: $this->table_name)
            ->field_is_null(field: $field);
    }

    private function is_null(string $field): DB {
        return $this->fields_is_null(field: $field);
    }
}
