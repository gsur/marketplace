<?php

namespace App\Services\MarketplaceUploader\MegamarketDriver;

use App\Services\MarketplaceUploader\Driver;
use Illuminate\Support\Facades\Storage;

class MegamarketDriver implements Driver
{
    private MegamarketXml $xml;
    private MegamarketClient $client;

    public function __construct() {

        $this->xml = new MegamarketXml();
        $this->client = new MegamarketClient();
    }

    public function prices( array $products ) : string {

        $prices = $this->getPrices( $products );

        return $this->client->setPrices( $prices );
    }

    public function import( array $products ) {

        $import = $this->getProductsForImport( $products );

        foreach ( $import[ 'categories' ] as $category ) {

            $this->xml->setCategory( id: $category[ 'id' ], name: $category[ 'name' ] );
        }

        foreach ( $import[ 'products' ] as $product ) {

            if ( is_null( $product[ 'price' ] ) )
                continue;

            $params = [];
            foreach ( $product[ 'params' ] as $param ) {

                $params[] = $this->xml->makeParam( name: $param[ 'name' ], value: $param[ 'value' ] );
            }

            $outlets = $this->xml->makeOutlets( id: $product[ 'outlets' ][ 'warehouse' ], instock: $product[ 'outlets' ][ 'stock' ] );

            $this->xml->setOffer(
                id: $product[ 'id' ],
                available: $product[ 'available' ],
                name: $product[ 'name' ],
                price: $product[ 'price' ],
                categoryId: $product[ 'categoryId' ],
                barcode: $product[ 'barcode' ],
                url: $product[ 'url' ],
                pictures: $product[ 'pictures' ],
                vendor: $product[ 'vendor' ],
                description: $product[ 'description' ],
                outlets: $outlets,
                params: $params
            );
        }

        Storage::put( 'megamarket.xml', $this->xml->asXml() );
    }

    public function stocks( array $products ) : string {

        $stocks = $this->getStocks( $products );

        return $this->client->setStocks( $stocks );
    }

    /**
     * Трансфортирование входящих данных в вид необходимый для megamarket
     *
     * {
    "stocks": [
    {
    "offerId": "7",
    "quantity": 798
    }
    ]
    }
     *
     *
     * @param array $products
     * @return array
     */
    private function getStocks( array $products ) : array {

        $productsStorage = new ProductsStorage();

        $productsUIDList = $productsStorage->getUIDList(); //Список товаров, которые хотя бы раз обновляли остаток

        $existingInStorageProducts = []; //Список товаров из erp, которые уже присутствуют в списке из БД

        $storeName = config( 'megamarket.stocks_from' );

        $stocks = [];
        foreach ( $products as $product ) {

            if ( isset( $product[ 'UID' ] ) && isset( $product[ 'Stores' ] ) ) {

                if ( !in_array( $product[ 'UID' ], $productsUIDList ) ) { //Если товар впервые обновляет остаток

                    $productsStorage->saveProduct( $product[ 'UID' ], false ); //Запись в БД
                } else { //Если товар уже обновлял остаток

                    $existingInStorageProducts[] = $product[ 'UID' ]; //Запись в список
                    $productsStorage->updateProduct( $product[ 'UID' ], false ); //Установка флага "был обнулён"
                }

                foreach ( $product[ 'Stores'] as $store ) {

                    if ( $store[ 'StoreName' ] === $storeName && isset( $store[ 'Available' ] ) ) {

                        $stock = [];
                        $stock[ 'offerId' ]  = $product[ 'UID' ];
                        $stock[ 'quantity' ] = $store[ 'Available' ];

                        $stocks[] = $stock;
                    }
                }
            }
        }
        //Остаются только те товары, что обновляли остаток, но не пришли в этот раз из erp
        $productsList = $productsStorage->getList( array_diff( $productsUIDList, $existingInStorageProducts ) );

        foreach ( $productsList as $product ) {

            if ( !$product->nullify ) {

                $stock = [];
                $stock['offerId'] = $product->UID;
                $stock['quantity'] = 0;

                $stocks[] = $stock;

                $product->nullify = true;
                $product->save();
            }
        }

        return $stocks;
    }

    /**
     * Трансфортирование входящих данных в вид необходимый для megamarket
     *
     * {
    "prices": [
    {
    "offerId": "10002179",
    "price":2000,
    "isDeleted": false
    }
    ]
    }
     *
     *
     * @param array $products
     * @return array
     */
    private function getPrices( array $products ) : array {

        $storeName = config( 'megamarket.prices_from' );

        $prices = [];
        foreach ( $products as $product ) {

            if ( isset( $product[ 'UID' ] ) && isset( $product[ 'Stores' ] ) ) {

                foreach ( $product[ 'Stores'] as $store ) {

                    if ( $store[ 'StoreName' ] === $storeName ) {

                        $price = [];
                        $price[ 'offerId' ]     = $product[ 'UID' ];
                        $price[ 'price' ]       = $this->getProductProp( $product, 'price_rur' );
                        $price[ 'isDeleted' ]   = false;

                        $prices[] = $price;
                    }
                }
            }
        }

        return $prices;
    }

    private function getProductsForImport( array $products ) : array {

        $storeName = config( 'megamarket.import_from' );

        $import = [];
        $categories = [];
        foreach ( $products as $product ) {

            if ( isset( $product[ 'Stores' ] ) ) {

                foreach ( $product[ 'Stores' ] as $store ) {

                    if ( $store[ 'StoreName' ] === $storeName ) {

                        $site = $this->getSite( $product[ 'UID' ] );

                        if ( !$site ) continue;

                        $productForImport = [];

                        $productForImport[ 'id' ]           = $product[ 'UID' ];
                        $productForImport[ 'name' ]         = $this->getProductProp( $product, 'manufacturer' ) . ' ' . $this->getProductProp( $product, 'name' );
                        $productForImport[ 'available' ]    = $this->getProductProp( $product, 'available' );
                        $productForImport[ 'price' ]        = $this->getProductProp( $product, 'price_rur' );
                        //У товаров с разных сайтов может совпадать id категорий с разными именами,
                        //поэтому в конец id добавляется индекс сайта
                        $productForImport[ 'categoryId' ]   = $this->getProductProp( $product, 'group_id' ) . $site[ 'index' ];
                        $productForImport[ 'barcode' ]      = '';
                        $productForImport[ 'url' ]          = $product[ 'links' ][ 'sites' ][ $site[ 'code' ] ];

                        $productForImport[ 'pictures' ]     = $this->getPictures( $site[ 'url' ], $product );

                        $productForImport[ 'vendor' ]       = $this->getProductProp( $product, 'manufacturer' );

                        $productForImport[ 'description' ]  = html_entity_decode( strip_tags( $this->getProductProp( $product, 'description' ) ) );

                        $productForImport[ 'outlets' ][ 'warehouse' ]   = '';
                        $productForImport[ 'outlets' ][ 'stock' ]       = $store[ 'Available' ];

                        $productForImport[ 'params' ]       = $this->getProductParams( $product );

                        $import[]     = $productForImport;

                        $category = [];
                        $category[ 'id' ]   = $productForImport[ 'categoryId' ];
                        $category[ 'name' ] = $product[ 'system' ][ 'in_group' ][ 'name' ];

                        $includeCategory = true;
                        foreach ( $categories as $exists )
                            if ( $exists[ 'id' ] === $category[ 'id' ] && $exists[ 'name' ] === $category[ 'name' ] )
                                $includeCategory = false;

                        if ( $includeCategory )
                            $categories[]   = $category;
                    }
                }
            }
        }

        return [

            'products'      => $import,
            'categories'    => $categories,
        ];
    }

    /**
     * @param string $site
     * @param array $product
     * @return array
     */
    private function getPictures( string $site, array $product ) : array {

        $pictures = [];
        $pictures[] = $this->getProductProp( $product, 'image' );
        $pictures[] = $this->getProductProp( $product, 'image2' );
        $pictures[] = $this->getProductProp( $product, 'image3' );
        $pictures[] = $this->getProductProp( $product, 'image4' );
        $pictures[] = $this->getProductProp( $product, 'image5' );
        $pictures[] = $this->getProductProp( $product, 'image6' );
        $pictures[] = $this->getProductProp( $product, 'image7' );
        $pictures[] = $this->getProductProp( $product, 'image8' );

        $pictures = array_filter( $pictures );

        return array_map( function ( $picture ) use ( $site ) {

            $lastSeparator = strrpos( $picture, '/' );
            $path = substr( $picture, 0, $lastSeparator );
            $file = substr( $picture, $lastSeparator + 1, strlen( $picture ) - 1 );

            return $site . trim( $path . '/source/' . $file, '/' );
        }, $pictures );
    }

    /**
     * Первые 3 цифры UID являются уникальными для сайта, на котором размещен товар
     *
     * @param string $uid
     * @return ?array
     */
    private function getSite( string $uid ) : ?array {

        $sites = [

            '101' => [

                'index' => '101',
                'code'  => 'techelement',
                'url'   => 'https://techelement.ru/'
            ],

            '102' => [

                'index' => '102',
                'code'  => 'welding-russia',
                'url'   => 'https://www.welding-russia.ru/'
            ],

            '103' => [

                'index' => '103',
                'code'  => 'svarru',
                'url'   => 'https://svarochnye-apparaty.ru/'
            ],
        ];

        return $sites[ substr( $uid, 0, 3 ) ] ?? null;
    }

    /**
     * @param array $product
     * @param string $prop
     * @return mixed
     */
    private function getProductProp( array $product, string $prop ) : mixed {

        return $product[ 'properties' ][ $prop ][ 'value' ] ?? null;
    }

    /**
     * @param array $product
     * @return array
     */
    private function getProductParams( array $product ) : array {

        $params = [

            "plasma_i_pv100",
            "weight",
            "dimensions",
            "base_voltage",
            "base_voltage_minmax",
            "cut_max_thickness",
            "cut_air_flow",
            "cut_air_pressure",
            "weldingtype",
            "plasma_i_min",
            "plasma_i_max",
            "base_protection_class",
            "base_isolation_class",
            "base_cosf",
            "torch_pv",
            "base_power_kva",
            "xx_voltage",
            "kpd",
            "temperature",
            "welding_voltage",
            "current_consumption",
            "frequency",
            "display",
            "number_phase",
            "method_arc",
            "mma_i_min",
            "mma_i_max",
            "mma_i_100pv",
            "mma_electrode_diameter",
            "tig_i_min",
            "tig_i_max",
            "tig_i_100pv",
            "gas_after_weld",
            "naks",
            "regimraboti",
            "gas_before_weld",
            "potrmoshnost",
            "mma_i_60pv",
            "mma_v0",
            "migmag_i_min",
            "migmag_i_max",
            "migmag_i_100pv",
            "migmag_i_60pv",
            "migmag_rollnumber",
            "migmag_wirespeed",
            "migmag_al_d",
            "migmag_st_d",
            "migmag_fx_d",
            "torch_length",
            "coolingtype",
            "migmag_wire_inout",
            "country",
            "potrebtok",
            "base_generatorpower",
            "machine_type",
            "migmag_coil_weight",
            "migmag_ss_d",
            "plasma_i_pv60",
            "plasma_cut_700mm",
            "cut_cutting_thick_proboi",
            "cut_receiver_volume",
            "cut_air_pressure_min",
            "cut_compressor_pressure_atm",
            "base_maxpower",
            "plasma_cut_380mm",
            "potrebmochnost",
            "torch_type",
            "migmag_cu_d",
            "compressor_max_pressure",
            "reducer_throughput_lmin",
            "reducer_throughput_m3",
            "reducer_mac_pressure_in",
            "reducer_work_pressure",
            "reducer_valve_pressure",
            "reducer_regulator_type",
            "reducer_burner_input_connection",
            "reducer_burner_output_connection",
            "reducer_gas",
            "migmac_i_25",
            "migmag_mma_i_pv25",
            "migmag_tig_i_pv25",
            "welding_vrd",
            "welding_anti_sticking",
            "welding_arc_force",
            "welding_hot_start",
            "diameter",
            "torch_plasma_pv60",
            "torches_ignition_type",
            "torches_type_connect",
            "migmac_i_30",
            "migmag_tig_electrode_diameter",
            "tig_i_60pv",
            "acc_volume",
        ];

        $productParams = [];
        foreach ( $params as $param )
            switch ( $param ) {

                case 'weight' :

                    $weight = $this->getProductProp( $product, 'weight' );
                    if( !$weight )
                        break;

                    $productParams[ 'Weight' ] = [
                        'name' => 'Weight',
                        'value' => $weight,
                    ];
                    break;

                case 'dimensions' :

                    $dimentions = $this->getProductProp( $product, 'dimensions' );
                    if( !$dimentions )
                        break;

                    $parsed = explode( 'x', $dimentions );
                    if ( count( $parsed ) < 3 )
                        $parsed = explode( 'х', $dimentions ); //!!!!!!!!!!!Кирилица
                    if ( count( $parsed ) < 3 )
                        break;

                    $productParams[ 'Length' ] = [
                        'name' => 'Length',
                        'value' => $parsed[ 0 ],
                    ];
                    $productParams[ 'Width' ] = [
                        'name' => 'Width',
                        'value' => $parsed[ 1 ],
                    ];
                    $productParams[ 'Height' ] = [
                        'name' => 'Height',
                        'value' => $parsed[ 2 ],
                    ];
                    break;

                default :

                    $productParams[ $param ] = $product[ 'properties' ][ $param ] ?? null;
                    break;
            }

        return array_filter( $productParams );
    }
}
