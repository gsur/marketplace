<?php

namespace App\Services\MarketplaceUploader\OzonDriver;

use App\Services\MarketplaceUploader\Driver;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;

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

        $body = json_encode( $products );
        $request = new \GuzzleHttp\Psr7\Request( 'POST', 'v1/product/import/stocks', [], $body );

        try {

            $result = $this->client->sendAsync($request)->wait();
        } catch ( ClientException $exception ) {

            $result = $exception->getResponse();
        }

        return $result->getBody()->getContents();
    }
}
