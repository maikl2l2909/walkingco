<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class TwcInventory extends Model
{
    use Importable;

    protected static $unguarded = true;
    protected $table = 'twc_inventory';
    protected $primaryKey = 'id';

    public static function addData($path)
    {
        $pdo = DB::connection()->getPdo();
        $pdo->exec("LOAD DATA LOCAL INFILE '{$path}' INTO TABLE twc_inventory FIELDS TERMINATED BY ',' OPTIONALLY ENCLOSED BY '\"' LINES TERMINATED BY '\n' IGNORE 1 LINES (@col1,@col2) set sku = @col1, quantity = @col2;");
    }
}
