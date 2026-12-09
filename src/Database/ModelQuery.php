<?php

declare(strict_types=1);

namespace DLCore\Database;

use DLCore\Core\Data\SQL\Predicate;
use DLCore\Core\Interfaces\SymbolTable;

final class ModelQuery implements SymbolTable {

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
}
