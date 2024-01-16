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
     * @param string $id Должен соответствовать артикулу оффера в системе учёта заказов мерчанта. Не должен содержать пробелов
     * @param bool $available Показывает доступность конкретного оффера
     * @param string $name Название оффера. Может присутствовать только в единственном экземпляре
     * @param string $price Цена оффера. Может присутствовать только в единственном экземпляре
     * @param string $categoryId id категории продавца, в которую входит данный оффер. Может присутствовать только в единственном экземпляре
     * @param string $barcode Штрих-код в формате EAN
     * @param string $vat Элемент содержит значение ставки НДС для товара: NO_VAT, VAT_10, VAT_20
     * @param string|null $url Ссылка на страницу оффера в магазине партнера
     * @param string|null $oldprice Старая цена оффера
     * @param array $pictures Ссылка на изображение оффера. Можно передавать несколько изображений, основным на витрине будет первое изображение.
     * @param DOMElement|null $shipmentOptions Элемент с описанием параметров отгрузки данного оффера
     * @param string|null $vendor Производитель
     * @param string|null $vendorCode Код производителя
     * @param string|null $model Модель, для объедения, товаров разного размера и цвета/принта необходимо корректно указать модель
     * @param string|null $description Описание, используется при создании новых карточек товаров
     * @param DOMElement|null $outlets Элемент с данными по остатку оффера
     * @param DOMElement[]|null $params Элемент со значением характеристики данного товара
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
        string $vat = 'VAT_0',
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

        $offer->appendChild( $this->xml->createElement( 'available', 'true' ) );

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
     * Элемент для магазина
     *
     * @param string $orderBefore время в часах, 24-часовой формат; час, до которого в этот день принимаются заказы для доставки за days дней
     * @param int $days число в днях, количество рабочих дней для доставки заказа
     * @param string $warehouseId склада, с которого будет осуществлена отгрузка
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
     * Элемент для конкретного товара
     *
     * @param string $orderBefore время окончания операционного дня (обязательный параметр)
     * @param int $days число в днях, количество рабочих дней для отгрузки заказа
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
     * @param string $id код склада (идентификатор), который вы указали в ЛКМ, раздел “Настройки” -“Доставка” / "Склад"
     * @param int $instock количество товара на складе (шт.)
     * @return DOMElement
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

    /**
     * @param string $id
     * @param string $rate
     * @return DOMElement
     * @throws DOMException
     */
    public function makeCurrency( string $id, string $rate ) : DOMElement {

        $currency = $this->xml->createElement( 'currency' );

        $currency->setAttribute( 'id', $id );
        $currency->setAttribute( 'rate', $rate );

        return $currency;
    }

    /**
     * @param DOMElement[] $currencies
     * @return void
     * @throws DOMException
     */
    public function setCurrencies( array $currencies ) : void {

        $currenciesElement = $this->xml->createElement( 'currencies' );

        foreach ( $currencies as $currency ) {

            $currenciesElement->appendChild( $currency );
        }

        $this->xml->getElementsByTagName( 'yml_catalog' )[ 0 ]->getElementsByTagName( 'shop' )[ 0 ]->appendChild( $currenciesElement );
    }
}
