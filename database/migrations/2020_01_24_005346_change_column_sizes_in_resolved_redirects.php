<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class ChangeColumnSizesInResolvedRedirects extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('resolved_redirects', function (Blueprint $table) {
            $table->string('from', 500)->change();
            $table->string('to', 500)->change();
            $table->dropIndex('resolved_redirects_from_unique');
            $table->unique(['from', 'store_id']);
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
            $table->dropIndex('resolved_redirects_from_store_id_unique');
            $table->unique('from');
            $table->string('to', 255)->change();
            $table->string('from', 255)->change();
        });
    }
}
