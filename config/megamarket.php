<?php

return [

    'template_path' => 'megamarket/megamarket_template.xml',
    'import_from' => 'Маркетплейсы',
    'stocks_from' => 'Маркетплейсы',
    'prices_from' => 'Маркетплейсы',
    'token' => env( 'MEGAMARKET_API_TOKEN' ),
    'price_difference' => [
        [
            'manuf' => 'Сварог',
            'sign' => '/',
            'coef' => 0.82,
        ],
    ]
];
