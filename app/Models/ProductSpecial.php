<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductSpecial extends Model
{
    protected $table = 'oc_product_special';

    protected $fillable = [
        'product_id',
        'price',
        'date_start',
        'date_end',
    ];
}
