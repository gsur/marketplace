<?php

namespace App\Services\MarketplaceUploader;

interface Driver
{
    public function import( array $products );
    public function stocks( array $products );
    public function prices( array $products );
}
