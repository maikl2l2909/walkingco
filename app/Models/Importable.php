<?php

namespace App\Models;

use Illuminate\Support\Facades\Log;

trait Importable
{
    public static function import($rows, $update = false)
    {
        $data = [];
        $ids  = [];
        foreach ($rows->getRecords() as $item) {
            try{
                $row = self::getRowData($item);
                if($update){
                    $dbItem = self::firstOrNew(self::getUniqueRowData($item));
                    $dbItem->fill($row);
                    $dirtyFields = $dbItem->getDirty();
                    $dbItem->save();

                    if (!empty($dirtyFields) && !empty($row['sku'])) {
                        $ids[] = $row['sku'];
                    }
                }else{
                    if(!empty($row['sku'])){
                        $ids[]  = $row['sku'];//todo pass key
                    }
                    $data[] = $row;
                }
            }catch (\Exception $e){
                Log::error('Row import '.$item.' failed: '. $e->getMessage());
            }
        }
        if($data){
            self::insert($data);
        }

        return $ids;
    }
}