<?php

namespace App\Services\MarketplaceUploader\MegamarketDriver;

use App\Models\Products;
use Illuminate\Database\Eloquent\Collection;

class ProductsStorage
{

    /**
     * @return array
     */
    public function getUIDList() : array {

        return Products::get()->pluck( 'UID' )->all();
    }

    public function getList( array $uids ) : Collection {

        return Products::whereIn( 'UID', $uids )->get();
    }

    /**
     * @param int $uid
     * @param bool $nullify
     * @return void
     */
    public function saveProduct( int $uid, bool $nullify ) : void {

        $product = new Products;
        $product->UID = $uid;
        $product->nullify = $nullify;
        $product->save();
    }

    public function updateProduct( int $uid, bool $nullify ) : void {

        $product = Products::where( 'UID', $uid )->first();
        if ( $product ) {

            $product->nullify = $nullify;
            $product->save();
        }
    }
}
