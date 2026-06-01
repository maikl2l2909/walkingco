<?php

use App\Models\Product;
use Illuminate\Database\Seeder;

class EnablePublishChangesForAllProducts extends Seeder
{
    public function run()
    {
        Product::where('publish_changes', 0)->update([
            'publish_changes' => 1
        ]);
    }
}
