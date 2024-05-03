<?php

namespace App\Services\MarketplaceUploader;

class MarketplaceUploader
{
    private array $drivers;

    public function __construct() {

        $this->drivers = config( 'markets.drivers' );
    }

    /**
     * @param array $products
     * @return void
     * @throws NotDriverException
     */
    public function stocks( array $products ) : void {

        foreach ( $this->drivers as $driverId => $driverClassName ) {

            $driver = new $driverClassName;

            if ( !( $driver instanceof Driver ) )
                throw new NotDriverException();

            $driver->stocks( $products );
            $driver->prices( $products );
            $driver->import( $products );
        }
    }
}
