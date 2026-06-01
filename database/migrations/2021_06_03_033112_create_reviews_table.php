<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateReviewsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('original_store_product_id')->nullable();
            $table->string('author');
            $table->string('email');
            $table->string('title');
            $table->string('body', 1500);
            $table->unsignedSmallInteger('rating');
            $table->string('reply', 1500)->nullable();
            $table->enum('status', ['published', 'unpublished', 'spam']);
            $table->boolean('flagged')->default(false);
            $table->timestamp('posted_at');
            $table->timestamp('replied_at')->nullable();
            $table->timestamps();

            $table->foreign('product_id')
                ->references('id')
                ->on('master_products')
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
        Schema::dropIfExists('reviews');
    }
}
