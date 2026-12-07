<?php

declare(strict_types=1);

namespace DLCore\Core\Errors;

use InvalidArgumentException;
use Throwable;

/**
 * Se lanza cuando un fragmento SQL (identificador, alias, columna) no cumple el formato permitido por el validador.
 *
 * Los mensajes nunca incluyen la entrada original, solo el byte ilegal en hexadecimal y su posición, para no
 * reflejar contenido potencialmente malicioso en logs o respuestas.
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
     * Devuelve (base 0) la posició del byte rechazado o `null` si no aplica.
     * 
     * @return int|null
     */
    public function get_offset(): ?int {
        return $this->offset;
    }

    /**
     * Devuelve el valor del byte rechazado o `null` si no aplica.
     * 
     * @return int|null
     */
    public function get_byte(): ?int {
        return $this->byte;
    }

    /**
     * Se lanza cuando el analizador léxico encuentra un byte fuera del alfabeto aceptado.
     *
     * @param string $input Cadena previamente analizada.
     * @param int $byte Byte que no forma parte del alfabeto aceptado.
     * @param int $offset Posición del byte rechazado durante el análisis léxico.
     * @param string|null $method_name Nombre del método o función desde donde se lanzó esta excepción.
     *
     * @return self
     */
    public static function illegal_byte(
        string $input,
        int $byte,
        int $offset,
        ?string $method_name = null
    ): self {
        /** @var non-empty-string $symbol */
        $symbol = $input[$offset];

        return $method_name === null
            ? new self(
                message: \vsprintf(
                    format: 'Byte ilegal «%s» (0x%02X) en el desplazamiento %d de la cadena "%s".',
                    values: [
                        $symbol,
                        $byte,
                        $offset,
                        $input
                    ]
                ),
                offset: $offset,
                byte: $byte
            )
            : new self(
                message: \vsprintf(
                    format: '%s: Byte ilegal «%s» (0x%02X) en el desplazamiento %d de la cadena "%s".',
                    values: [
                        $method_name,
                        $symbol,
                        $byte,
                        $offset,
                        $input
                    ]
                ),
                offset: $offset,
                byte: $byte
            );
    }

    /**
     * Identificador vacío.
     *
     * Genera una excepción cuando el identificador proporcionado está vacío y no puede ser evaluado
     * por el autómata.
     * 
     * @param string|null $method_name Nombre del método o función con el método donde debería
     *                    aparecer el error.
     * 
     * @return self
     */
    public static function empty_identifier(?string $method_name = null): self {
        return $method_name !== null
            ? new self("{$method_name}: El identificador no puede estar vacío.")
            : new self('El identifiador no puede estar vacío.');
    }

    /**
     * Punto inicial, final o repetido (`.a`, `a.`, `a..b`).
     * 
     * @param int $offset Posición del cursor donde se encontró el error.
     * @param string|null $method_name Nombre del método o función que desencadenó el error.
     * @return InvalidSQLFormatException
     */
    public static function misplaced_dot(int $offset, ?string $method_name = null): self {
        return $method_name === null
            ? new self(
                message: \vsprintf(format: 'Punto mal ubicado en el desplazamiento %d.', values: [$offset]),
                offset: $offset,
                byte: 0x2e
            )
            : new self(
                message: \vsprintf(
                    format: '%s: Punto mal ubicado en el desplazamiento %d.',
                    values: [$method_name, $offset]
                ),
                offset: $offset,
                byte: 0x2e
            );
    }

    /**
     * Segmento que comienza con un dígito.
     * 
     * Genera una excepción cuando un segmeto comienza con un byte que no está permitido como 
     * carácter inicial, indicando su valor hexadecimal y su posición dentro de la cadena evaluada.
     * 
     * @param int $byte Byte que desencadenó el error.
     * @param int $offset Posición del byte que desencadenó el error durante el análisis léxico.
     * @param string|null $method_name Método o nombre de función que desencadenó esta excepción.
     * @return InvalidSQLFormatException
     */
    public static function invalid_segment_start(int $byte, int $offset, ?string $method_name = null): self {
        return $method_name === null
            ? new self(
                message: \vsprintf(
                    format: 'El segmento no puede comenzar con el byte 0x%02X (desplazamiento %d).',
                    values: [$byte, $offset]
                ),
                offset: $offset,
                byte: $byte
            )
            : new self(
                message: \vsprintf(
                    format: '%s: El segmento no puede comenzar con el byte 0x%02X (desplazamiento %d)',
                    values: [$method_name, $byte, $offset]
                ),
                offset: $offset,
                byte: $byte
            );
    }

    /**
     * Crea la excepción para un elemento que supera un límite permitido.
     *
     * Se usa cuando el elemento evaluado (un segmento, la cantidad de segmentos, la longitud de un identificador)
     * excede el máximo establecido. El mensaje indica el elemento afectado y el valor máximo permitido:
     *
     * ```
     * len(element) > limit  ⟹  throw
     * ```
     *
     * Si se indica `$method_name`, el mensaje lo antepone para identificar el punto del código que detectó el exceso.
     *
     * @param string      $what        Descripción del elemento que excede el límite (por ejemplo, `"segments"` o
     *                                 `"segment length"`).
     *                                 No debe contener la entrada original del usuario.
     * 
     * @param int         $limit       Valor máximo permitido.
     * @param string|null $method_name Nombre del método o función que desencadenó esta excepción, o `null`
     *                                 si no aplica.
     *
     * @return self Instancia lista para lanzarse con `throw`.
     *
     * @example
     * throw InvalidSQLFormatException::limit_exceeded('segment length', 64);
     * // "segment length supera el límite permitido de 64."
     *
     * @example
     * throw InvalidSQLFormatException::limit_exceeded('segments', 3, __METHOD__);
     * // 'SQLIdentifierValidator::validate: "segments" supera el límite permitido de 3.'
     */
    public static function limit_exceeded(string $what, int $limit, ?string $method_name = null): self {
        return $method_name === null
            ? new self(
                \vsprintf('%s supera el límite permitido de %d.', [$what, $limit])
            )
            : new self(\vsprintf(
                format: '%s: "%s" supera el límite permitido de %d.',
                values: [$method_name, $what, $limit]
            ));
    }
}
