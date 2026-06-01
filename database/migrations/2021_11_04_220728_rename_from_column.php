<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class RenameFromColumn extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('calendar_events', function (Blueprint $table) {
            $table->renameColumn('from', 'start');
            $table->unsignedInteger('store_id')->after('vendor_id');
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
        Schema::table('calendar_events', function (Blueprint $table) {
            $table->renameColumn('start', 'from');
            $table->dropForeign('calendar_events_store_id_foreign');
            $table->dropColumn('store_id');
        });
    }
}
