<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\ShopifyStore;
use App\Services\Logger\Shopify;
use Carbon\Carbon;
use DateTime;
use Els\Shopify\Api;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDO;

class MetafieldsSync extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'metafields:sync {--domain=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync ip metafields with shopify store';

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
     * @param Api     $api
     * @param Shopify $log
     *
     * @return mixed
     * @throws \Exception
     */
    public function handle(Api $api, Shopify $log)
    {
        if ($this->option('domain')) {
            $shops = ShopifyStore::where('myshopify_domain', $this->option('domain'))->get();
        } else {
            $shops = ShopifyStore::getAllEnabled();
        }

        foreach ($shops as $shop) {
            try {
                $api->setCredentials($shop->myshopify_domain, $shop->getToken());
                $ids = Product::getIdsWhereMetafieldUpdated($shop->id);
                $chunkedIds = array_chunk($ids, 500);

                foreach ($chunkedIds as $groupIds) {
                    $metafields = Product::getMetafieldsByIds($groupIds, $shop->id);

                    foreach ($metafields as $metafield) {
                        try {
                            if ( ! empty($metafield->shopify_product_id)) {
                                $api->post('products/'.$metafield->shopify_product_id.'/metafields', [
                                    'metafield' => [
                                        'key'        => 'ip_ids',
                                        'namespace'  => 'twc',
                                        'value_type' => 'json_string',
                                        'value'      => $metafield->ip_metafield,
                                    ],
                                ]);
                                $metafield->metafield_synced_at = Carbon::now();
                                $metafield->save();
                            }
                        } catch (\Exception $exception) {
                            $log->error('Metafield import failed.', [
                                'Shopify product ID' => $metafield->shopify_product_id,
                                'Error message' => $exception->getMessage()
                            ]);
                        }
                    }
                }
            } catch (\Exception $exception) {
                $log->error('Metafields import failed', [
                    'Error message' => $exception->getMessage()
                ]);
            }
        }
    }
}
