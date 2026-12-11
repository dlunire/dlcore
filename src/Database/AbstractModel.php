<?php

declare(strict_types=1);

namespace DLCore\Database;

use DLCore\Core\Data\SQL\Range;
use DLCore\Core\Data\SQL\Predicate;
use DLCore\Core\Enums\LogicalOperator;
use DLCore\Core\Interfaces\SymbolTable;

abstract class AbstractModel implements SymbolTable {

    protected static ?string $table = null;

    protected static ?string $query = null;

    public static function where(Predicate $predicate): DB {
        self::determine_table();
        // exit;
        $db = ModelQuery::new(
            db: DB::get_instance()->from('dl_products')
        )->where(
            predicate: $predicate
        );

        return $db;
    }

    public static function between(string $field, Range $range, LogicalOperator $logical = LogicalOperator::AND): DB {
        return ModelQuery::new(db: DB::new()->from('dl_products'))
            ->between(
                field: $field,
                range: $range,
                logical: $logical
            );
    }

    private static function get_table(): ?string {
        /** @var non-empty-string|null $table */
        $table = static::$table;
        static::$table = null;

        return $table;
    }

    private static function determine_table(): ?string {
        /** @var non-empty-string $classname */
        $classname = static::class;

        /** @var int $size */
        $size = \strlen($classname);

        /** @var int $start_offset */
        $start_offset = 0;

        $buffer = [];

        for ($offset = $size - 1; $offset >= 0; $offset--) {
            /** @var non-empty-string $symbol */
            $symbol = $classname[$offset];

            /** @var int $byte */
            $byte = self::SYMBOL_TO_BYTE[$symbol];

            if ($byte > 0x40 && $byte < 0x5b) {
                $byte += 0x20;
                $buffer[$offset] = self::BYTE_TO_SYMBOL[$byte];
            }

            if ($byte === 0x5c) {
                // print_r("{$symbol} → {$byte}" . PHP_EOL);
                $start_offset = $offset;
                break;
            };
        }

        $buffer[$start_offset] = true;

        // echo "SYMBOL: {$classname[$start_offset]}\n";
        // print_r($buffer);
        // echo PHP_EOL;
        return "";
    }
}
