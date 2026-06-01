<?php

use App\Models\Product;
use App\Models\ShopifyStore;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class EnablePublishChangesForProducts extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $stores = ShopifyStore::all();
        $pdo = DB::connection()->getPdo();

        foreach ($stores as $store) {
            try {
                $pdo->exec("UPDATE `master_products` mp
                                  INNER JOIN
                                `store_products` sp ON sp.product_id = mp.id 
                            SET 
                                mp.publish_changes = 1
                            WHERE
                                sp.store_id = {$store->id}");
            } catch (Exception $exception) {
                Log::error("Enabling of publish changes failed. " . $exception->getMessage());
            }
        }
    }
}
