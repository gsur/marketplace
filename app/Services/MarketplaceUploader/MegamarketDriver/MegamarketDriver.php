<?php

namespace App\Services\MarketplaceUploader\MegamarketDriver;

use App\Services\MarketplaceUploader\Driver;
use Illuminate\Support\Facades\Storage;

class MegamarketDriver implements Driver
{
    private MegamarketXml $xml;

    public function __construct() {

        $this->xml = new MegamarketXml();
    }
    public function import( array $products ) {


        $this->xml->setShipmentOptions( 12, 22, 1 );
    $this->xml->setCategory( 1, 'Name' );
    $this->xml->setCategory( 2, parentId:3 );
//    $this->xml->setOffer( 2, true, 'Name', 20.33, 12, shipmentOptions: $this->xml->makeShipmentOption( 12 ) );

dump( $this->xml->asXml());
    }

    public function stocks( array $products ) {


    }
}
