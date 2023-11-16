<?php

namespace App\Services\MarketplaceUploader\OzonDriver;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Psr7\Request;

class OzonClient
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

    private function clientResult( $uri = '', $body = null, string $method = 'POST', $headers = []  ) {

        try {

            $request = new \GuzzleHttp\Psr7\Request( $method, $uri, $headers, $body );

            $result = $this->client->sendAsync( $request )->wait();
        } catch ( ClientException $exception ) {

            $result = $exception->getResponse();
        }

        return $result->getBody()->getContents();
    }

    public function setStocks( string $body ) {

        return $this->clientResult( 'v2/products/stocks', $body );
    }

    public function getWareHouses() {

        return $this->clientResult( 'v1/warehouse/list' );
    }
}
