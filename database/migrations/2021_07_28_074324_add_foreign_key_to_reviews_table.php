<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddForeignKeyToReviewsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::statement("ALTER TABLE `reviews` MODIFY `body` VARCHAR(3000);");
        DB::statement("ALTER TABLE `reviews` MODIFY `original_store_product_id` BIGINT(20) UNSIGNED NOT NULL;");
        Schema::table('reviews', function (Blueprint $table) {
            $table->foreign('original_store_product_id')
                ->references('id')
                ->on('store_products')
                ->onDelete('CASCADE');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('reviews', function (Blueprint $table) {
//            $table->string('body', 1500)->change();
//            $table->unsignedBigInteger('original_store_product_id')->nullable()->change();
            $table->dropIndex('reviews_original_store_product_id_foreign');
        });
    }
}
