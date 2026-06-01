<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ShipheroDropshipInventory extends Model
{
    protected $table = 'shiphero_dropship_inventory';

    public static function importDataFromSnapshot($path)
    {
        $pdo = DB::connection()->getPdo();
        $eol = PHP_EOL;
        $pdo->exec("TRUNCATE TABLE `shiphero_dropship_inventory`");
        $query = <<<SQL
            LOAD DATA LOCAL INFILE '{$path}' 
            INTO TABLE shiphero_dropship_inventory 
            FIELDS TERMINATED BY ',' 
            OPTIONALLY ENCLOSED BY '\"' 
            LINES TERMINATED BY '{$eol}' 
            IGNORE 1 
            LINES (@col1,@col2) 
            set sku = @col1, qty = @col2, updated_at=now(), created_at=now();
SQL;

        $pdo->exec($query);
    }
}
