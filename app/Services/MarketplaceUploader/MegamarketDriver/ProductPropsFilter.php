<?php

namespace App\Services\MarketplaceUploader\MegamarketDriver;

class ProductPropsFilter
{
    private array $manufPriceDifferenceCondition;

    public function __construct( array $manufPriceDifferenceCondition ) {

        $this->manufPriceDifferenceCondition = $manufPriceDifferenceCondition;
    }

    /**
     * Меняет цену товара определенного бренда из условий
     *
     * @param string $manufacturer
     * @param int|float $price
     * @return float|int
     */
    public function priceDifference( string $manufacturer, int|float $price ) {

        foreach ( $this->manufPriceDifferenceCondition as $conditions ) {

            if ( $conditions[ 'manuf' ] == $manufacturer )
                return ( int ) $this->diffPrice( $price, $conditions[ 'sign' ], $conditions[ 'coef' ] );
        }

        return $price;
    }

    private function diffPrice( int|float $price, string $sign, int|float $coefficient ) {

        return match ( $sign ) {

            '/' => $price / $coefficient,

            default => $price,
        };
    }
}
