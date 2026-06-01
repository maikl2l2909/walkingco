<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model
{
    protected static $unguarded = true;
    protected $table = 'purchase_orders';
}