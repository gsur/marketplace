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


    public function stocks( array $products ) {

        $warehouseID = $this->getWarehouseIdByName( 'Склад Софийская' );

        if ( $warehouseID ) {

            //Трансфортирование входящих данных в вид необходимый для ozon
            /**
             * {
             * "stocks": [
             * {
             * "offer_id": "PG-2404С1",
             * "product_id": 55946,
             * "stock": 4
             * }
             * ]
             * }
             */
            $products = array_map( function ($item) use ( $warehouseID ) {

                return [
                    "offer_id"      => $item['articulus'],
                    "product_id"    => 0,
                    "stock"         => $item['stock'],
                    "warehouse_id"  => $warehouseID,
                ];
            }, $products );

            $body = json_encode(['stocks' => $products]);

            return $this->client->setStocks( $body );
        }

        return null;
    }

    public function getWarehouseIdByName( string $name ) {

        $warehouses = json_decode( $this->client->getWareHouses(), true );

        $warehouses = $warehouses[ 'result' ] ?? [];

        foreach ( $warehouses as $warehouse ) {

            if ( $warehouse[ 'name' ] === $name ) {

                return $warehouse[ 'warehouse_id' ];
            }
        }

        return 0;
    }
}
