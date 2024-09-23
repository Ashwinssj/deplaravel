<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductDescription extends Model
{
    protected $table = 'oc_product_description';

    protected $fillable = [
        'product_id',
        'name',
    ];
}
