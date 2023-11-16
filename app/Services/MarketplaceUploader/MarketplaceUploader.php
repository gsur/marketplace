<?php

namespace App\Services\MarketplaceUploader;

class MarketplaceUploader
{
    private array $drivers;

    public function __construct() {

        $this->drivers = config( 'markets.drivers' );
    }

    public function upload( array $products ) {

        foreach ( $this->drivers as $driverId => $driverClassName ) {

            $driver = new $driverClassName;

            if ( !( $driver instanceof Driver ) )
                throw new NotDriverException();

            $driver->import( $products );
            $driver->stocks( $products );
        }
    }
}
