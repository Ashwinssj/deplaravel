<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductDiscount extends Model
{
    protected $table = 'oc_product_discount';

    protected $fillable = [
        'product_id',
        'price',
        'date_start',
        'date_end',
    ];
}
