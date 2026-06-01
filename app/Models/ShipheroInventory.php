<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ShipheroInventory extends Model
{
    protected $table = 'shiphero_inventory';

    public static function importDataFromSnapshot($path, $id)
    {
        $pdo = DB::connection()->getPdo();
        $eol = PHP_EOL;
        $pdo->exec("DELETE FROM `shiphero_inventory` WHERE warehouse_id = '{$id}'");
        $query = <<<SQL
            LOAD DATA LOCAL INFILE '{$path}'
            INTO TABLE shiphero_inventory
            FIELDS TERMINATED BY ','
            OPTIONALLY ENCLOSED BY '\"'
            LINES TERMINATED BY '{$eol}'
            IGNORE 1
            LINES (@col1, @col2)
            set sku = @col1, qty = @col2, warehouse_id = '{$id}', updated_at=now(), created_at=now();
SQL;

        $pdo->exec($query);
    }

}
