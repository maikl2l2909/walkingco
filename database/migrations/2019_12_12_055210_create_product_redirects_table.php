<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateProductRedirectsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('product_redirects', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('clsvenstyclr',16);
            $table->string('twc_old_url')->index();
            $table->timestamps();
            $table->unique(['clsvenstyclr','twc_old_url']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('product_redirects');
    }
}
