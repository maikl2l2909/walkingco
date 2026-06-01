<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CollectionRedirectsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('collection_redirects', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('store_id');
            $table->string('from',500);
            $table->string('to',500)->nullable();
            $table->boolean('uploaded')->default(false);
            $table->timestamps();
            $table->unique(['store_id','from']);
            $table->foreign('store_id')
                ->references('id')
                ->on('shopify_stores')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('collection_redirects');
    }
}
