<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ShipheroQuantity extends Model
{
    protected static $unguarded = true;

    /**
     * @param $path
     */
    public static function refreshData($path)
    {
        self::truncate();
        $pdo   = DB::connection()->getPdo();
        $query = <<<QRY
            LOAD DATA LOCAL INFILE '{$path}' 
                INTO TABLE shiphero_quantities 
            FIELDS TERMINATED BY ',' OPTIONALLY ENCLOSED BY '\"'
            LINES TERMINATED BY '\n' 
            IGNORE 1 
            LINES (@col1,@col2,@col3,@col4,@col5,@col6,@col7,@col8,@col9,@col10)
                set name = @col1,
                    on_hand = @col2,
                    available = @col3,
                    reserved = @col4,
                    sku = @col5,
                    warehouse = @col6,
                    backorder = @col7,
                    sell_ahead = @col8,
                    on_order = @col9,
                    pending_return = @col10,
                    created_at = NOW(),
                    updated_at = NOW();
QRY;

        $pdo->exec($query);

        $query = <<<QRY
            UPDATE `inventory_quantities` iq
            INNER JOIN (select sku, sum(Available) as qty from shiphero_quantities group by sku) as sq 
              ON iq.sku = sq.sku
            SET iq.qty = sq.qty, iq.updated_at = NOW();
QRY;

        DB::statement($query);

        $pdo->exec("INSERT IGNORE INTO inventory_quantities (company_id, sku, qty) SELECT p.company_id, sq.sku, SUM(sq.Available) as qty FROM shiphero_quantities sq INNER JOIN products p on sq.sku=p.sku LEFT JOIN inventory_quantities iq ON iq.sku = sq.sku WHERE iq.id IS NULL group by 1,2;");
    }
}
