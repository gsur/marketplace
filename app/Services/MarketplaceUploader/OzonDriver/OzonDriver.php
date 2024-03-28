<?php

namespace App\Services\MarketplaceUploader\OzonDriver;

use App\Services\MarketplaceUploader\Driver;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Psr7\Request;

class OzonDriver implements Driver
{

    private OzonClient $client;

    public function __construct() {

        $this->client = new OzonClient();
    }

    public function import( array $products ) {

    }


    /**
     * @param array $products
     * @return string|null
     */
    public function stocks( array $products ) : string {

        $products = $this->getStocks( $products );

        $body = json_encode( $products );

        return $this->client->setStocks( $body );
    }

    /**
     * Трансфортирование входящих данных в вид необходимый для ozon
     *
     * {
      "stocks": [
              {
                  "offer_id": "PG-2404С1",
                  "product_id": 55946,
                  "stock": 4
              }
          ]
      }
     *
     *
     * @param array $products
     * @return array
     */
    private function getStocks( array $products ) : array {

        $warehouseID = $this->getWarehouseIdByName( config( 'ozon.warehouse_name') );

        if ( !$warehouseID )
            return [];

        $storeName = config( 'ozon.stocks_from' );

        $stocks = [];
        foreach ( $products as $product ) {
            //Бренд не ПТК
            if ( isset(  $product[ 'properties' ][ 'manufacturer' ][ 'value' ] )
                &&  $product[ 'properties' ][ 'manufacturer' ][ 'value' ] != 'ПТК' ) {

                if ( isset($product['ItemArt']) && isset($product['Stores'])) {

                    foreach ( $product[ 'Stores'] as $store ) {

                        if ( $store[ 'StoreName' ] === $storeName && isset( $store[ 'Available' ] ) ) {

                            $stock = [];
                            $stock[ 'offer_id' ]        = $product[ 'ItemArt' ];
                            $stock[ 'stock' ]           = $store[ 'Available' ];
                            $stock[ 'product_id' ]      = 0;
                            $stock[ 'warehouse_id' ]    = $warehouseID;

                            $stocks[] = $stock;
                        }
                    }
                }
            }
        }

        return [ 'stocks' => $stocks ];
    }


    /**
     * @param string $name
     * @return mixed
     */
    public function getWarehouseIdByName( string $name ) : mixed {

        $warehouses = json_decode( $this->client->getWarehouses(), true );

        $warehouses = $warehouses[ 'result' ] ?? [];

        foreach ( $warehouses as $warehouse ) {

            if ( $warehouse[ 'name' ] === $name ) {

                return $warehouse[ 'warehouse_id' ];
            }
        }

        return null;
    }

    public function prices(array $products)
    {
        // TODO: Implement prices() method.
    }
}
