<?php

declare(strict_types=1);

namespace DLCore\Core\Validators;

use DLCore\Core\Errors\InvalidSQLFormatException;
use DLCore\Core\Interfaces\SymbolTable;

final class SQLIdentifierValidator implements SymbolTable {

    /**
     * Tamaño del identificador
     * 
     * @var int $size
     */
    private readonly int $size;

    /**
     * Posición del cursor del autómata
     * 
     * @var int $offset
     */
    private int $offset = 0;

    private function __construct(private readonly string $identifier) {
        $this->size = \strlen($identifier);
    }

    /**
     * Valida un identificador de SQL.
     * 
     * @param string $identifier
     * @return static
     */
    public static function new(string $identifier): static {
        $identifier = \trim($identifier);
        return new static($identifier);
    }

    /**
     * Valida si la columna tiene bytes aceptados válidos
     * 
     * @return void
     * @throws InvalidSQLFormatException
     */
    public function validate(): void {
        if ($this->size === 0) {
            echo "SQLIdentifierValidator::validate(): ";
            throw InvalidSQLFormatException::empty_identifier();
        }

        /** @var int $last_index */
        $last_index = $this->size - 1;

        while ($this->offset < $this->size) {
            /** @var int $byte */
            $byte = self::SYMBOL_TO_BYTE[$this->identifier[$this->offset]];

            /** @var int|null $next_byte */
            $next_byte = $this->offset < $last_index
                ? self::SYMBOL_TO_BYTE[$this->identifier[$this->offset + 1]]
                : null;

            if (
                ($this->offset === 0 && $byte === self::DOT) ||
                ($byte === $next_byte && $byte === self::DOT) ||
                ($byte === self::DOT && $this->offset === $last_index)
            ) {
                echo "SQLIdentifierValidator::validate(): ";
                throw InvalidSQLFormatException::misplaced_dot($this->offset);
            }

            if (!(self::ACCEPTED_BYTES[$byte] ?? false)) {
                echo "SQLIdentifierValidator::validate(): ";
                throw InvalidSQLFormatException::illegal_byte(
                    input: $this->identifier,
                    byte: $byte,
                    offset: $this->offset
                );
            }

            $this->offset++;
        }
    }
}
