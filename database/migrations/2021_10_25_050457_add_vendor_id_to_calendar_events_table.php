<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddVendorIdToCalendarEventsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('calendar_events', function (Blueprint $table) {
            $table->unsignedInteger('vendor_id')->after('title');
            $table->foreign('vendor_id')
                ->references('id')
                ->on('vendors');
            $table->dropColumn('color');
            $table->dropColumn('to');
            $table->date('from')->change();
            $table->decimal('sales')->default(0)->after('title');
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
            $table->dropForeign('calendar_events_vendor_id_foreign');
            $table->dropColumn('vendor_id');
            $table->dateTime('to')->after('from');
            $table->string('color')->after('to');
            $table->dateTime('from')->change();
            $table->dropColumn('sales');
        });
    }
}