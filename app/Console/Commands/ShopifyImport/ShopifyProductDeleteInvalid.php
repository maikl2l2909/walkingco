<?php
namespace App\Console\Commands\ShopifyImport;
use App\Models\Product;
use App\Models\ShopifyStore;
use Els\Shopify\Api;
use Illuminate\Support\Facades\DB;
use Illuminate\Console\Command;
class ShopifyProductDeleteInvalid extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'shopify-products:delete-invalid {--domain=} {--brand=}';
    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Remove products with empty desc from shopify store';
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
        $vendorName = $this->option('brand');
        if ($this->confirm('Delete invalid products for '.$shop->myshopify_domain.'?')) {
            $api->setCredentials($shop->myshopify_domain, $shop->getToken());

            $storeId = $shop->id;
            $query = Product::from('master_products as mp')
                ->distinct()
                ->select('sp.shopify_product_id')
                ->join('store_products as sp', function ($join) use ($storeId) {
                    $join->on('sp.product_id', '=', 'mp.id');
                    $join->on('sp.store_id', '=', DB::raw($storeId));
                })
                ->join('vendors as v', function ($join) {
                    $join->on('v.vendor_id', '=', 'mp.vendor_id');
                    $join->on('v.company_id', '=', 'mp.company_id');
                })
                ->leftJoin('images as i', function ($join) {
                    $join->on('i.clsvenstyclr', '=', 'mp.ip_clsvenstyclr');
                })
                ->where(function ($query) {
                    $query->whereNull('i.image_1')
                        ->orWhereNull('mp.product_name')
                        ->orWhereRaw("`mp`.`product_description` = ''");
                })
                ->where('mp.publish_changes', 1)
                ;
            if($vendorName){
                $query->where('v.brand_name', $vendorName);
            }

            $pids = $query->get()
                ->map(function ($item) {
                    return $item->shopify_product_id;
                })
                ->toArray();

            if($pids){
                $api->eachPage('products', function ($products) use ($api) {
                    foreach ($products as $product) {
                        try {
                            $this->info($product->id.' '.$product->title);
                            //$api->delete('products/'.$product->id);
                        } catch (\Exception $exception) {
                            $this->error($exception->getMessage());
                        }
                    }
                }, ['fields'=>'id,title','ids' => implode(',',$pids)]);
            }
        }
    }
}

