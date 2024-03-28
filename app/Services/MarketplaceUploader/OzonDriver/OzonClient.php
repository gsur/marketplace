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
        "stocks": [
                    {
                        "offer_id": "PH11042",
                        "product_id": 313455276,
                        "stock": 100,
                        "warehouse_id": 22142605386000
                    }
                ]
            }
     * Отдает
     * Успех
     * {
        "result": [
            {
                "warehouse_id": 22142605386000,
                "product_id": 118597312,
                "offer_id": "PH11042",
                "updated": true,
                "errors": [ ]
            }
        ]
        }
     * Ошибка
     * {
        "code": 0,
            "details": [
                {
                    "typeUrl": "string",
                    "value": "string"
                }
            ],
            "message": "string"
        }
     * @param string $body
     * @return string
     */
    public function setStocks( string $body ) : string {

        return $this->clientResult( 'v2/products/stocks', $body );
    }

    /**
     * Отдает
     * Успех
     * {
        "result": [
                {
                    "warehouse_id": 15588127982000,
                    "name": "Proffi (Панорама Групп)",
                    "is_rfbs": false
                },
                ...
            ]
         }
     * Ошибка
     * {
            "code": 0,
            "details": [
                {
                    "typeUrl": "string",
                    "value": "string"
                }
            ],
            "message": "string"
        }
     * @return string
     */
    public function getWarehouses() : string {

        return $this->clientResult( 'v1/warehouse/list' );
    }
}
