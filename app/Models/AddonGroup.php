<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Class AddonGroup
 *
 * @package App\Models
 * @property $name
 * @property $heading
 */
class AddonGroup extends Model
{
    protected $table = 'addon_groups';

    protected static $unguarded = true;

    public function products()
    {
        return $this->belongsToMany(Product::class, 'addon_group_master_product', 'addon_group_id', 'master_product_id');
    }

    public function getName()
    {
        return $this->name;
    }

    public function setName(string $name)
    {
        $this->name = $name;

        return $this;
    }

    public function getHeading()
    {
        return $this->heading;
    }

    public function setHeading(string $heading)
    {
        return $this->heading = $heading;
    }

    public static function getGroup($id)
    {
        return self::query()
            ->from('addon_groups as ag')
            ->select(['mp.id', 'ag.name', 'ag.heading', 'mp.product_name', 'p.original_price', 'v.brand_name', 'mp.clsvenstyclr', DB::raw("if(i.image_1 = '',null, i.image_1) image")])
            ->join('addon_group_master_product as agm', 'agm.addon_group_id', '=', 'ag.id')
            ->join('master_products as mp', 'mp.id', '=', 'agm.master_product_id')
            ->join('products as p', function($join) {
                $join->on('p.clsvenstyclr', '=', 'mp.clsvenstyclr');
                $join->on('p.company_id', '=', 'mp.company_id');
            })
            ->join('vendors as v', function($join) {
                $join->on('v.company_id', '=', 'mp.company_id');
                $join->on('v.vendor_id', '=', 'mp.vendor_id');
            })
            ->leftJoin('images as i', 'i.clsvenstyclr', '=', 'mp.ip_clsvenstyclr')
            ->where('ag.id', $id)
            ->groupBy(['mp.id', 'ag.name', 'ag.heading', 'mp.product_name', 'p.original_price', 'v.brand_name', 'mp.clsvenstyclr', 'image'])
            ->get();
    }
}
