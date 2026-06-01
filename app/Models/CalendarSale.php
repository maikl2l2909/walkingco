<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CalendarSale extends Model
{
    protected $fillable = ['store_id', 'date', 'sales_value'];
    protected $table = 'calendar_sales';
}
