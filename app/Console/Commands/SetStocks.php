<?php

namespace App\Console\Commands;


use App\Services\ErpProductLoader\ErpProductLoader;
use App\Services\MarketplaceUploader\MarketplaceUploader;
use App\Services\MarketplaceUploader\MegamarketDriver\ProductsStorage;
use App\Services\MarketplaceUploader\OzonDriver\OzonDriver;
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
        $epLoader = new ErpProductLoader();

        $mpUploader = new MarketplaceUploader();

        $mpUploader->stocks( $epLoader->getProducts() );

        return 0;
    }
}
