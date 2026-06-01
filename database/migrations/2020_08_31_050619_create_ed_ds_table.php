<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateEdDsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('ed_ds')) {
            Schema::create('ed_ds', function (Blueprint $table) {
                $table->integer('vendor_id')->nullable();
                $table->bigInteger('skuscount')->default(0);
                $table->decimal('qty', 32, 0)->nullable();
                $table->dateTime('createdate');
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Schema::dropIfExists('ed_ds');
    }
}
