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
     * Получить массив остатков вида [ артикул => остаток ]
     *
     * @return array
     */
    public function getStocks() {

        $products = $this->getProducts();

        $stocks = [];
        foreach ( $products as $product ) {

            if ( isset( $product[ 'ItemArt' ] ) && isset( $product[ 'Stores' ] ) ) {

                foreach ( $product[ 'Stores'] as $store ) {

                    if ( $store[ 'StoreName' ] === "Маркетплейсы" && isset( $store[ 'Total' ] ) ) {

                        $stock = [];
                        $stock[ 'articulus' ] = $product[ 'ItemArt' ];
                        //Временно наличие необходимо поставить 0
                        $stock[ 'stock' ] = 0;//$store[ 'Total' ];

                        $stocks[] = $stock;
                    }
                }
            }
        }

        return $stocks;
    }
}
