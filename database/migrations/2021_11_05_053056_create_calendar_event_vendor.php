<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateCalendarEventVendor extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('calendar_events', function (Blueprint $table) {
            $table->dropForeign('calendar_events_vendor_id_foreign');
            $table->dropColumn('vendor_id');
        });

        Schema::create('calendar_event_vendor', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('calendar_event_id')->unsigned();
            $table->unsignedInteger('vendor_id')->unsigned();
            $table->unique(['calendar_event_id', 'vendor_id']);
            $table->foreign('calendar_event_id')
                ->references('id')
                ->on('calendar_events')
                ->onDelete('cascade');
            $table->foreign('vendor_id')
                ->references('id')
                ->on('vendors')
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
            $table->unsignedInteger('vendor_id')->after('title');
            $table->foreign('vendor_id')
                ->references('id')
                ->on('vendors');
        });

        Schema::dropIfExists('calendar_event_vendor');
    }
}
