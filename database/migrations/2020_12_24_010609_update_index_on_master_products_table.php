<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class UpdateIndexOnMasterProductsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('master_products', function (Blueprint $table) {
            $table->dropUnique(['company_id','clsvenstyclr']);
            $table->unique(['company_id','ip_clsvenstyclr']);
            $table->index('company_id', 'clsvenstyclr');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('master_products', function (Blueprint $table) {
            $table->dropUnique(['company_id', 'ip_clsvenstyclr']);
            $table->dropIndex(['company_id', 'clsvenstyclr']);
            $table->unique(['company_id','clsvenstyclr']);
        });
    }
}
