<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddSizesIndexChangeProductsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::statement("ALTER TABLE `products` MODIFY `wac_code` SMALLINT DEFAULT null;");
        DB::statement("ALTER TABLE `colors` MODIFY `clsvenstyclr` VARCHAR(25) DEFAULT null;");
        Schema::table('sizes', function (Blueprint $table) {
            $table->index(['company_id','vendor_id','size_id']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::statement("ALTER TABLE `products` MODIFY `wac_code` varchar 255 DEFAULT null;");
        DB::statement("ALTER TABLE `colors` MODIFY `clsvenstyclr` VARCHAR(255) DEFAULT null;");
        Schema::table('sizes', function (Blueprint $table) {
            $table->dropIndex('sizes_company_id_vendor_id_size_id_index');
        });
    }
}
