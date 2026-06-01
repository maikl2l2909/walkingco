<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductGender extends Model
{
    protected $table = 'product_genders';

    public static function getGenderListForForm($companyId)
    {
        return self::where('company_id', $companyId)->get()->pluck('gender', 'id')->toArray();
    }
}
