<?php

namespace App\Services\ErpProductLoader;

use GuzzleHttp\Client;

class ErpProductLoader
{
    private Client $client;

    public function __construct() {

        $this->client = new Client( [

            'base_uri' => config( 'erp.micro' ),
            'headers' => [

                'x-access-key' => config( 'erp.key' ),
            ],
        ] );
    }

    public function getProducts() {

        return json_decode( $this->client->get( '' )->getBody()->getContents(), true );
    }

    /**
     * Получить массив остатков вида [[ артикул, остаток ], ...]
     *
     * @return array
     */
    public function getStocks( string $storeName ) {

        $products = $this->getProducts();

        $stocks = [];
        foreach ( $products as $product ) {

            if ( isset(  $product[ 'properties' ][ 'manufacturer' ][ 'value' ] )
                &&  $product[ 'properties' ][ 'manufacturer' ][ 'value' ] != 'ПТК' ) {

                if ( isset($product['ItemArt']) && isset($product['Stores'])) {

                    foreach ( $product[ 'Stores'] as $store ) {

                    if ( $store[ 'StoreName' ] === $storeName && isset( $store[ 'Available' ] ) ) {

                        $stock = [];
                        $stock[ 'articulus' ]   = $product[ 'ItemArt' ];
                        $stock[ 'stock' ]       = $store[ 'Available' ];

                            $stocks[] = $stock;
                        }
                    }
                }
            }
        }

        return $stocks;
    }
}
