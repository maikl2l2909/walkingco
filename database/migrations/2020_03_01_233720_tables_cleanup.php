<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

class TablesCleanup extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $dbs_for_remove = [
            "ints",
            "products_blanks",
            "products_blanks_link",
            "product_tags_temp",
            "prodfix",
            "resolved_redirects_bk_2.27.2020",
            "TEMPPRODDESC",
            "TEMPPRODNAME",
            "variant_upsells_prtyord",
            'shiphero_order_items',
            "shiphero_dropship_order_items",
            "shiphero_dropship_orders",
            'twc_producttag',
            'twc_producttag_db_bk',
            'twc_producttaggroups',
            'twc_producttaggroups_db_bk',
            'twc_producttagxref',
            'twc_producttagxref_db_bk',
            "stores",// +model + crudContoller + request
            "store_batch_pushes",// +model + vendor related logic?
            "subdepartments", // +model +crudController + request
            'collection_redirects', // +model + command (CollectionRedirectsIndex, CollectionRedirectsImport)
            'abeo_invalid_skus', // +model + command + related logic(ShopifyProductsPull)
            'inventory', // +model +crudController +request
            'product_names',// +model +crudController +request and related logic
            'product_descriptions', // +model +crudController +request and related logic
        ];

        foreach ($dbs_for_remove as $dbName) {
            DB::statement("DROP TABLE IF EXISTS `{$dbName}`;");
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        //
    }
}
