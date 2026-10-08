<?php

declare(strict_types=1);

return [
    'table_prefix' => getenv('BOOK_CATALOG_TABLE_PREFIX') ?: (getenv('PW_TABLE_PREFIX') ?: 'pw_'),
];