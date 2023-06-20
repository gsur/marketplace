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
}
