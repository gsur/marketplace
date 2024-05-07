<?php

namespace App\Services\MarketplaceUploader\MegamarketDriver;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;

class MegamarketClient
{
    private Client $client;
    private string $token;

    public function __construct() {

        $this->token = config( 'megamarket.token' );

        $this->client = new Client( [

            'base_uri' => 'https://api.megamarket.tech/api/merchantIntegration/v1/offerService/',
            'headers' => [

                'Content-Type' => 'application/json',
            ],
        ] );
    }

    /**
     * @param string $uri
     * @param string|null $body
     * @param string $method
     * @param array $headers
     * @return string
     */
    private function clientResult( string $uri = '', ?string $body = null, string $method = 'POST', array $headers = []  ) : string {

        try {

            $request = new \GuzzleHttp\Psr7\Request( $method, $uri, $headers, $body );

            $result = $this->client->sendAsync( $request )->wait();
        } catch ( ClientException $exception ) {

            $result = $exception->getResponse();
        }

        return $result->getBody()->getContents();
    }

    /**
     * Принимает
     * {
    "meta": {},
    "data": {
    "token": "********-****-****-****-************",
    "stocks": [
    {
    "offerId": "7",
    "quantity": 798
    }
    ]
    }
    }
     * Ошибка
     * 500
     *
     * @param array $stocks
     * @return string
     */
    public function setStocks( array $stocks ) : string {

        return $this->clientResult( 'stock/update', json_encode(
            [
                'meta' => [],
                'data' => [

                    'token' => $this->token,
                    'stocks' => $stocks,
                ]
            ]
        ) );
    }

    /**
     * Принимает
     * {
    "meta": {},
    "data": {
    "token": "********-****-****-****-************",
    "prices": [
    {
    "offerId": "10002179",
    "price":2000,
    "isDeleted": false //----если false то старая цена не удаляется, а у товара показаны 2 цены
    }
    ]
    ]
    }
    }
     * Ошибка
     * 500
     *
     * @param array $prices
     * @return string
     */
    public function setPrices( array $prices ) : string {

        return $this->clientResult( 'manualPrice/save', json_encode(
            [
                'meta' => [],
                'data' => [

                    'token' => $this->token,
                    'prices' => $prices,
                ]
            ]
        ) );
    }
}
