<?php

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TitleProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $pdo = DB::connection()->getPdo();
        try {
            $pdo->exec("UPDATE `master_products` mp INNER JOIN
                        (SELECT clsvenstyclr, company_id, MAX(ip_description) max_description FROM products GROUP BY clsvenstyclr, company_id) p
                          ON p.clsvenstyclr = mp.clsvenstyclr AND p.company_id = mp.company_id
                          SET
                             mp.product_name = max_description,
                             mp.publish_changes = 0
                          WHERE
                             mp.product_name = '';
                         ");
        } catch (Exception $exception) {
            Log::error("Adding title failed. " . $exception->getMessage());
        }
    }
}
