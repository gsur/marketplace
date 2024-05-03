<?php

namespace App\Http\Controllers;

use App\Services\AMPQueue\AMPQueue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MegamarketController extends Controller
{

    public function newOrder( Request $request ) {

        return $this->order( $request->getContent(), 'new' );
    }

    public function cancelOrder( Request $request ) {

        return $this->order( $request->getContent(), 'cancel' );
    }

    private function order( $content, $type ) {

        $queue = new AMPQueue();
        $queue->connect();
        Log::info( $content );
        $queue->order( $content, $type );
        $queue->close();

        return response( json_encode( [
                'data' => [],
                'meta' => [],
                'success' => 1, ] )
        )->withHeaders( [ 'Content-Type' => 'application/json' ] );
    }
}
