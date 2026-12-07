<?php

declare(strict_types=1);

namespace DLCore\Core\Errors;

use InvalidArgumentException;
use Throwable;

/**
 * Se lanza cuando un fragmento SQL (identificador, alias, columna) no cumple
 * el formato permitido por el validador.
 *
 * Los mensajes nunca incluyen la entrada original, solo el byte ilegal en
 * hexadecimal y su posición, para no reflejar contenido potencialmente
 * malicioso en logs o respuestas.
 *
 * @package DLCore\Core\Errors
 *
 * @version v1.0.0
 * @license AGPL-3.0-or-later
 *
 * @example
 * throw InvalidSqlFormatException::illegal_byte(0x27, 4);
 */
class InvalidSQLFormatException extends InvalidArgumentException {

    /**
     * @param string         $message  Descripción del error.
     * @param int|null       $offset   Posición (base 0) del byte que provocó el rechazo.
     * @param int|null       $byte     Valor del byte rechazado, en [0, 255].
     * @param Throwable|null $previous Excepción previa, si existe.
     */
    public function __construct(
        string $message,
        private readonly ?int $offset = null,
        private readonly ?int $byte = null,
        ?Throwable $previous = null
    ) {
        parent::__construct(
            message: $message,
            code: 500,
            previous: $previous
        );
    }

    /**
     * Posición (base 0) del byte rechazado, o `null` si no aplica.
     */
    public function get_offset(): ?int {
        return $this->offset;
    }

    /**
     * Valor del byte rechazado, o `null` si no aplica.
     */
    public function get_byte(): ?int {
        return $this->byte;
    }

    /**
     * Byte fuera del alfabeto aceptado.
     */
    public static function illegal_byte(
        string $input,
        int $byte,
        int $offset
    ): self {
        $symbol = $input[$offset];

        return new self(
            \sprintf(
                "Byte ilegal {$symbol} (0x%02X) en el desplazamiento %d de la cadena \"%s\".",
                $byte,
                $offset,
                $input
            ),
            $offset,
            $byte
        );
    }

    /**
     * Identificador vacío.
     *
     * Genera una excepción cuando el identificador proporcionado
     * está vacío y no puede ser evaluado por el autómata.
     */
    public static function empty_identifier(): self {
        return new self('El identificador no puede estar vacío.');
    }

    /**
     * Punto inicial, final o repetido (`.a`, `a.`, `a..b`).
     */
    public static function misplaced_dot(int $offset): self {
        return new self(
            \sprintf('Punto mal ubicado en el desplazamiento %d.', $offset),
            $offset,
            0x2E
        );
    }

    /**
     * Segmento que comienza con un dígito.
     *
     * Genera una excepción cuando un segmento comienza con un byte
     * que no está permitido como carácter inicial, indicando su valor
     * hexadecimal y su posición dentro de la cadena evaluada.
     */
    public static function invalid_segment_start(int $byte, int $offset): self {
        return new self(
            \sprintf('El segmento no puede comenzar con el byte 0x%02X (desplazamiento %d).', $byte, $offset),
            $offset,
            $byte
        );
    }

    /**
     * Segmento o cantidad de segmentos por encima del límite permitido.
     *
     * Genera una excepción cuando el elemento evaluado supera el límite
     * establecido, indicando el elemento afectado y el valor máximo permitido.
     */
    public static function limit_exceeded(string $what, int $limit): self {
        return new self(
            \sprintf('%s supera el límite permitido de %d.', $what, $limit)
        );
    }
}
