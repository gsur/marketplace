<?php

namespace App\Console\Commands;

use App\Services\ErpProductLoader\ErpProductLoader;
use App\Services\MarketplaceUploader\MarketplaceUploader;
use App\Services\MarketplaceUploader\MegamarketDriver\MegamarketDriver;
use Illuminate\Console\Command;

class Test extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test1';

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
        $epLoader = new ErpProductLoader();
        $products = $epLoader->getProducts();
//        dd($products[0]);
//        foreach ( $products as $product  )
//        dump($product['properties']['dimensions'] ?? null);
//        dd(1);
//        $props = [];
//        foreach ( $products as $product  ) {
//            dump($product[ 'UID']);
//            dump($product['links']);
//        }

        $mpUploader = new MegamarketDriver();

        $mpUploader->import( $products );

        return 0;
    }
}
