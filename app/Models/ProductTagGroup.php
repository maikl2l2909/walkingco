<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductTagGroup extends Model
{
    protected $table = 'twc_producttaggroups';
    public $timestamps = false;

    public static function getGroupIdByName($company_id, $groupName = 'Category')
    {
        $res = self::select('group_id')
            ->where('company_id', $company_id)
            ->where('group_name', $groupName)
            ->get();
        if ($res) {
            return $res[0]->group_id;
        }

        return null;
    }
}
