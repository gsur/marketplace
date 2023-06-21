<?php

namespace App\Console\Commands;


use App\Services\ErpProductLoader\ErpProductLoader;
use App\Services\MarketplaceUploader\MarketplaceUploader;
use Illuminate\Console\Command;

class SetStocks extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'set:stocks';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $client = new ErpProductLoader();
        $stocks = $client->getStocks();

        //Временно наличие необходимо поставить 0
        foreach ( $stocks as $key => $value ) {

            $stocks[ $key ][ 'stock' ] = 0;
        }

        $mpUploader = new MarketplaceUploader();

        $stocks = array_map( function( $item ) {

            return [
                "offer_id" => $item[ 'articulus' ],
                "product_id" => 0,
                "stock" => $item[ 'stock' ],
            ];
        }, $stocks );


        $mpUploader->upload( $stocks );

        return 0;
    }
}
