<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class ChangeProductsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::statement("ALTER TABLE `products` MODIFY `created_at` date DEFAULT null;");
        DB::statement("ALTER TABLE `products` MODIFY `last_modified_date` date DEFAULT null;");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::statement("ALTER TABLE `products` MODIFY `created_at` varchar(20) DEFAULT null;");
        DB::statement("ALTER TABLE `products` MODIFY `last_modified_date` varchar(20) DEFAULT null;");
    }
}
