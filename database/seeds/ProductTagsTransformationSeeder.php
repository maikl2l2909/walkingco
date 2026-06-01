<?php

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\ProductTagGroup;

class ProductTagsTransformationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        ProductTagGroup::where('company_id', '=', 1)->update([
            'company_id' => '01'
        ]);
        ProductTagGroup::where('company_id', '=', 2)->update([
            'company_id' => '02'
        ]);

        $query = <<< EOT
insert ignore into tag_groups (company_id, name)
select company_id, group_name from twc_producttaggroups;
EOT;
        $pdo = DB::connection()->getPdo();
        $sth = $pdo->prepare($query);
        $sth->execute();

        $query = "insert ignore into tags (tag_group_id, name, url) 
select tg.id, tt.product_tag_name, tt.product_tag_url from twc_producttag tt
straight_join twc_producttaggroups ttg on tt.group_id = ttg.group_id and ttg.company_id = tt.company_id
straight_join tag_groups tg on ttg.group_name = tg.name and ttg.company_id = tg.company_id";

        $pdo = DB::connection()->getPdo();
        $sth = $pdo->prepare($query);
        $sth->execute();

        $query = <<< EOT
insert ignore into product_tags (product_id, tag_id)
select mp.id, t.new_id from twc_producttagxref tr
straight_join master_products mp on mp.company_id = tr.company_id and mp.clsvenstyclr = tr.clsvenstyclr
straight_join (
select t.id as new_id, tt.product_tag_id as old_id, tt.company_id as company_id from twc_producttag tt
straight_join twc_producttaggroups ttg on tt.group_id = ttg.group_id and ttg.company_id = tt.company_id
straight_join tag_groups tg on ttg.company_id = tg.company_id and ttg.group_name = tg.name
straight_join tags t on tg.id = t.tag_group_id and tt.product_tag_name = t.name
) t on t.company_id = tr.company_id and t.old_id = tr.product_tag_id
EOT;

        $pdo = DB::connection()->getPdo();
        $sth = $pdo->prepare($query);
        $sth->execute();
    }
}
