<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddIndexToResolvedRedirectsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('resolved_redirects', function (Blueprint $table) {
            $table->index('shopify_redirect_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('resolved_redirects', function (Blueprint $table) {
            $table->dropIndex('resolved_redirects_shopify_redirect_id_index');
        });
    }
}
