<?php

namespace App\Services\MarketplaceUploader\OzonDriver;

use App\Services\MarketplaceUploader\Driver;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Psr7\Request;

class OzonDriver implements Driver
{

    private Client $client;

    public function __construct() {

        $this->client = new Client( [

            'base_uri' => 'https://api-seller.ozon.ru',
            'headers' => [

                'Client-Id' => config( 'ozon.client_id'),
                'Api-Key' => config( 'ozon.api_key'),
                'Content-Type' => 'application/json',
            ],
        ] );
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

            $request = new \GuzzleHttp\Psr7\Request('POST', 'v2/products/stocks', [], $body);

            return $this->clientResult($request);
        }

        return null;
    }

    public function warehouseList() {

        $request = new \GuzzleHttp\Psr7\Request( 'POST', 'v1/warehouse/list' );

        return $this->clientResult( $request );
    }

    public function getWarehouseIdByName( string $name ) {

        $warehouses = json_decode( $this->warehouseList(), true );

        $warehouses = $warehouses[ 'result' ] ?? [];

        foreach ( $warehouses as $warehouse ) {

            if ( $warehouse[ 'name' ] === $name ) {

                return $warehouse[ 'warehouse_id' ];
            }
        }

        return 0;
    }

    private function clientResult( Request $request ) {

        try {

            $result = $this->client->sendAsync($request)->wait();
        } catch ( ClientException $exception ) {

            $result = $exception->getResponse();
        }

        return $result->getBody()->getContents();
    }
}
