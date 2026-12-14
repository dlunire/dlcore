<?php

declare(strict_types=1);

namespace DLCore\Database;

// TODO: provisionalmente es una clase regular, pero en realidad debe ser una clase 
// abstracta.
abstract class Table extends AbstractModel {
    protected ?string $table = null;

    public function __construct() {
        parent::__construct(
            table_name: $this->table
        );
    }
}
