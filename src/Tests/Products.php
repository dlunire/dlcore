<?php

declare(strict_types=1);

namespace DLCore\Tests;

use DLCore\Database\Table;

final class Products extends Table {
    protected ?string $table = 'dl_products';

    // protected ?string $query = 'SELET * FROM dl_products';  
}
    