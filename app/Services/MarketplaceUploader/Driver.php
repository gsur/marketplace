<?php

namespace App\Services\MarketplaceUploader;

interface Driver
{
    public function import( array $products );
    public function stocks( array $products );
}
