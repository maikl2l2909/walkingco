<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class MasterProductQuantity extends Model
{
    protected $table = 'master_product_quantities';

    public static function updateQuantities()
    {
        $pdo = DB::connection()->getPdo();
        $pdo->exec("
            update master_product_quantities mpq
            inner join (
                select mp.id as product_id, sum(IF(iq.qty IS NULL, 0, iq.qty) + IF(di.qty IS NULL, 0, di.qty)) as quantity, 
                  sum(IF(s.size_id IS NOT NULL AND p.wac_code < 9 AND p.export_flag != 9 AND (iq.qty > 0 OR di.qty > 0), 1, 0)) as eligible_quantity from master_product_quantities mpq2
                inner join master_products mp on mpq2.product_id = mp.id
                inner join products as p on p.company_id = mp.company_id AND p.clsvenstyclr = mp.clsvenstyclr
                left join dropship_inventory as di on di.gtin = p.gtin
                left join inventory_quantities as iq on iq.sku = p.sku AND iq.company_id = p.company_id
                inner join sizes as s on s.size_id = p.size_id and s.vendor_id = p.vendor_id
                  and s.div_id = p.division_id and s.company_id = p.company_id
                group by mp.id
            ) as t on mpq.product_id = t.product_id
            set mpq.quantity = t.quantity, mpq.eligible_quantity = t.eligible_quantity, updated_at = now();
        ");

        $pdo->exec("
            insert into master_product_quantities (product_id, quantity, eligible_quantity, created_at, updated_at) 
            select mp.id as product_id, sum(IF(iq.qty IS NULL, 0, iq.qty) + IF(di.qty IS NULL, 0, di.qty)) as quantity, 
                   sum(IF(s.size_id IS NOT NULL AND p.wac_code < 9 AND p.export_flag != 9 AND (iq.qty > 0 OR di.qty > 0), 1, 0)) as eligible_quantity, now() as created_at, now() as updated_at from master_products mp
                left join master_product_quantities mpq2 on mp.id = mpq2.product_id
                inner join products as p on p.company_id = mp.company_id AND p.clsvenstyclr = mp.clsvenstyclr
                left join dropship_inventory as di on di.gtin = p.gtin
                left join inventory_quantities as iq on iq.sku = p.sku AND iq.company_id = p.company_id
                inner join sizes as s on s.size_id = p.size_id and s.vendor_id = p.vendor_id
                  and s.div_id = p.division_id and s.company_id = p.company_id
                where mpq2.id is NULL
                group by mp.id;
        ");
    }
}
