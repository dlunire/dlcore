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
     * @param string $identifier Identificador a ser analizado
     * @return static
     */
    public static function new(string $identifier): static {
        return new static(
            identifier: \trim($identifier)
        );
    }

    /**
     * Valida si la columna tiene bytes aceptados válidos y devuelve una instancia de {@see self}
     * 
     * @param string|null $method_name Nombre del método o función donde aparece el error
     * @return self
     * @throws InvalidSQLFormatException
     */
    public function validate(?string $method_name = null): self {
        if ($this->size === 0) {
            throw InvalidSQLFormatException::empty_identifier(method_name: $method_name);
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
                throw InvalidSQLFormatException::misplaced_dot(
                    offset: $this->offset,
                    method_name: $method_name
                );
            }

            if (!(self::ACCEPTED_BYTES[$byte] ?? false)) {
                throw InvalidSQLFormatException::illegal_byte(
                    input: $this->identifier,
                    byte: $byte,
                    offset: $this->offset,
                    method_name: $method_name
                );
            }

            $this->offset++;
        }

        return $this;
    }

    /**
     * Devuelve el identificador o entrada previamente analizado
     * 
     * @return non-empty-string
     */
    public function get_identifier(): string {
        return $this->identifier;
    }
}
