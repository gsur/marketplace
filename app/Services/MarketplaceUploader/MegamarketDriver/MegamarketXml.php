<?php

namespace App\Services\MarketplaceUploader\MegamarketDriver;

use DOMElement;
use DOMException;
use Illuminate\Support\Facades\Storage;

class MegamarketXml
{

    private \DOMDocument $xml;

    public function __construct() {

        $this->xml = new \DOMDocument( encoding: 'UTF-8' );
        $this->xml->loadXML( Storage::get( config( 'megamarket.template_path' ) ) );

        $this->xml->getElementsByTagName( 'yml_catalog' )[ 0 ]->setAttribute( 'date', now( 'Europe/Moscow' )->format( 'Y-m-d H:i' ) );
    }

    /**
     * @return bool|string
     */
    public function asXml() : bool|string {

        return $this->xml->saveXML();
    }

    /**
     * @param int $id
     * @param string $name
     * @param int|null $parentId
     * @return void
     * @throws DOMException
     */
    public function setCategory( int $id, string $name = '', int $parentId = null ) : void {

        $category = $this->xml->createElement( 'category', $name );
        $category->setAttribute( 'id', $id );
        if ( $parentId )
            $category->setAttribute( 'parentId', $parentId );

        $this->xml->getElementsByTagName( 'shop' )[ 0 ]->getElementsByTagName( 'categories' )[ 0 ]->appendChild( $category );
    }

    /**
     * @param string $id
     * @param bool $available
     * @param string $name
     * @param string $price
     * @param string $categoryId
     * @param string $barcode
     * @param string|null $vat
     * @param string|null $url
     * @param string|null $oldprice
     * @param array $pictures
     * @param DOMElement|null $shipmentOptions
     * @param string|null $vendor
     * @param string|null $vendorCode
     * @param string|null $model
     * @param string|null $description
     * @param DOMElement|null $outlets
     * @param DOMElement[]|null $param
     * @return void
     * @throws DOMException
     */
    public function setOffer(
        string $id,
        bool $available,
        string $name,
        string $price,
        string $categoryId,
        string $barcode,
        string $vat = null,
        string $url = null,
        string $oldprice = null,
        array $pictures = [],
        DOMElement $shipmentOptions = null,
        string $vendor = null,
        string $vendorCode = null,
        string $model = null,
        string $description = null,
        DOMElement $outlets = null,
        array $params = [] ) : void {

        $offer = $this->xml->createElement( 'offer' );

        $offer->setAttribute( 'id', str_replace( ' ', '', $id ) );
        $offer->setAttribute( 'available', $available );

        $offer->appendChild( $this->xml->createElement( 'name', $name ) );
        $offer->appendChild( $this->xml->createElement( 'price', $price ) );
        $offer->appendChild( $this->xml->createElement( 'categoryId', $categoryId ) );
        $offer->appendChild( $this->xml->createElement( 'barcode', $barcode ) );

        if ( $url )
            $offer->appendChild( $this->xml->createElement( 'url', $url ) );
        if ( $vat )
            $offer->appendChild( $this->xml->createElement( 'vat', $vat ) );
        if ( $oldprice )
            $offer->appendChild( $this->xml->createElement( 'oldprice', $oldprice ) );

        foreach ( $pictures as $picture )
            $offer->appendChild( $this->xml->createElement( 'picture', $picture ) );

        if ( $shipmentOptions )
            $offer->appendChild( $shipmentOptions );
        if ( $vendor )
            $offer->appendChild( $this->xml->createElement( 'vendor', $vendor ) );
        if ( $vendorCode )
            $offer->appendChild( $this->xml->createElement( 'vendorCode', $vendorCode ) );
        if ( $model )
            $offer->appendChild( $this->xml->createElement( 'model', $model ) );
        if ( $description )
            $offer->appendChild( $this->xml->createElement( 'description', $description ) );
        if ( $outlets )
            $offer->appendChild( $outlets );

        foreach ( $params as $param )
            $offer->appendChild( $param );

        $this->xml->getElementsByTagName( 'shop' )[ 0 ]->getElementsByTagName( 'offers' )[ 0 ]->appendChild( $offer );
    }

    /**
     * @param string $orderBefore
     * @param int $days
     * @param string $warehouseId
     * @return void
     * @throws DOMException
     */
    public function setShipmentOptions( string $orderBefore, int $days, string $warehouseId ) : void {

        $shipmentOptions = $this->xml->createElement( 'shipment-options' );

        $option = $this->xml->createElement( 'option' );
        $option->setAttribute( 'order-before', $orderBefore );
        $option->setAttribute( 'days', $days );
        $option->setAttribute( 'id', $warehouseId );

        $shipmentOptions->appendChild( $option );

        $this->xml->getElementsByTagName( 'yml_catalog' )[ 0 ]->getElementsByTagName( 'shop' )[ 0 ]->appendChild( $shipmentOptions );
    }

    /**
     * @param string $orderBefore
     * @param int $days
     * @return DOMElement
     * @throws DOMException
     */
    public function makeShipmentOption( string $orderBefore, int $days = 0 ) : DOMElement {

        $option = $this->xml->createElement( 'option' );
        $option->setAttribute( 'order-before', $orderBefore );
        $option->setAttribute( 'days', $days );

        return $option;
    }

    /**
     * @param string $id
     * @param int $instock
     * @return DOMElement|false
     * @throws DOMException
     */
    public function makeOutlets( string $id, int $instock ) : DOMElement {

        $outlets = $this->xml->createElement( 'outlets' );

        $outlet = $this->xml->createElement( 'outlet' );
        $outlet->setAttribute( 'id', $id );
        $outlet->setAttribute( 'instock', $instock );

        $outlets->appendChild( $outlet );

        return $outlets;
    }

    /**
     * @param string $name
     * @param $value
     * @return DOMElement
     * @throws DOMException
     */
    public function makeParam( string $name, $value ) : DOMElement {

        $param = $this->xml->createElement( 'param', $value );

        $param->setAttribute( 'name', $name );

        return $param;
    }
}
