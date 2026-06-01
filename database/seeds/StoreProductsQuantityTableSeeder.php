<?php

use Illuminate\Database\Seeder;

// composer require laracasts/testdummy
use Illuminate\Support\Facades\DB;
use Laracasts\TestDummy\Factory as TestDummy;

class StoreProductsQuantityTableSeeder extends Seeder
{
    public function run()
    {
        $query = "UPDATE store_products sp
                    INNER JOIN
                (SELECT 
                   IF(p.company_id=\"02\" AND p.export_flag=20 AND p.wac_code=\"06\", 
                          1000, 
                          SUM(IF(iq.qty IS NOT NULL, iq.qty, 0) + IF(di.qty IS NOT NULL, di.qty, 0))
                          ) AS quantity,
                        mp.id,
                        mp.company_id
                FROM
                    master_products mp
				INNER JOIN products p on p.clsvenstyclr=mp.clsvenstyclr and p.company_id=mp.company_id
                LEFT JOIN inventory_quantities iq ON iq.company_id = p.company_id
                    AND iq.sku = p.sku
                LEFT JOIN dropship_inventory di ON di.gtin = p.gtin
                GROUP BY mp.id, mp.company_id, p.export_flag, wac_code) AS t1 ON t1.id = sp.product_id
            SET 
                sp.quantity = t1.quantity;";

        DB::statement($query);
    }
}
