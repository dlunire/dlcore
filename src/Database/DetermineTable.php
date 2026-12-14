<?php

declare(strict_types=1);

use DLCore\Core\Interfaces\SymbolTable;

final class DetermineTable implements SymbolTable {

    private readonly int $size;

    private int $ofset = 0;

    private function __construct(
        private readonly string $class_or_query
    ) {
        $this->size = \strlen($class_or_query);
    }

    public static function new(string $class_or_query): self {
        return new self(
            class_or_query: \trim($class_or_query)
        );
    }

    /**
     * Devuelve el nombre de la tabla correspodiente a la clase que la ejecutó.
     * 
     * @return non-empty-string
     */
    public function get_table(): string {
        return "dl_product";
    }

    /**
     * Determina y devuelve el nombre de la tabla asociada a la clase.
     * 
     * @return string
     */
    private function determine_table(): string {

        return "";
    }
}
