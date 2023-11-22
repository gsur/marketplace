<?php

    return [

        'drivers' => [
            'ozon' => \App\Services\MarketplaceUploader\OzonDriver\OzonDriver::class,
            'megamarket' => \App\Services\MarketplaceUploader\MegamarketDriver\MegamarketDriver::class,
        ],
    ];
