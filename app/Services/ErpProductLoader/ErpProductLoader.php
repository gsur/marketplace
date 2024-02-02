<?php

namespace App\Services\ErpProductLoader;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;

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

    /**
     * @return array
     */
    public function getProducts() : array {

        try {

            $result =  $this->client->get( '' );
        } catch ( ClientException $exception ) {

            $result = $exception->getResponse();
        } catch ( GuzzleException $exception ) {

            $result = $exception->getMessage();

            Log::error( $result );

            return [];
        }

        return json_decode( $result->getBody()->getContents(), true ) ?? [];
    }
}
