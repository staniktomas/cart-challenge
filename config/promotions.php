<?php

declare(strict_types=1);

return [
    [
        'code' => 'SAVE10',
        'type' => 'percentage',
        'value' => 10,
        'productIds' => null,
    ],
    [
        'code' => 'TSHIRT20',
        'type' => 'product_percentage',
        'value' => 20,
        'productIds' => ['TSHIRT'],
    ],
    [
        'code' => 'BOOK500',
        'type' => 'product_fixed',
        'value' => 500,
        'productIds' => ['BOOK'],
    ],
];
