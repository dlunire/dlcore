<?php

declare(strict_types=1);

namespace DLCore\Database;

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
            db: DB::get_instance()->from($this->table_name)
        )->where(
            predicate: $predicate
        );

        return $db;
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
}
