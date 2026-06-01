<?php
namespace App\Console\Commands\ShopifyImport;
use App\Models\ShopifyStore;
use Els\Shopify\Api;
use Illuminate\Console\Command;
class ShopifyProductDelete extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'shopify-products:delete {--domain=}';
    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Remove all products from shopify store';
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
     * @param Api $api
     *
     * @return mixed
     */
    public function handle(Api $api)
    {
        $shop = ShopifyStore::where('myshopify_domain', $this->option('domain'))->first();
        if ($this->confirm('Delete all the products for '.$shop->myshopify_domain.'?')) {
            $api->setCredentials($shop->myshopify_domain, $shop->getToken());
            $api->eachPage('products', function ($products) use ($api) {
                foreach ($products as $product) {
                    try {
                        //$api->delete('products/'.$product->id);
                    } catch (\Exception $exception) {}
                }
            }, ['id']);
        }
    }
}

