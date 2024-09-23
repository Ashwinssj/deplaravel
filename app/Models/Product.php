<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $table = 'oc_product';
    protected $primaryKey = 'product_id';
    public $timestamps = false;

    protected $fillable = [
        'price',
        'quantity',
        'status',
    ];

    public function description()
    {
        return $this->hasOne(ProductDescription::class, 'product_id');
    }

    public function productDescription()
    {
        return $this->hasOne(ProductDescription::class, 'product_id', 'product_id');
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'oc_product_to_category', 'product_id', 'category_id');
    }

    public function manufacturer()
    {
        return $this->belongsTo(Manufacturer::class, 'manufacturer_id', 'manufacturer_id');
    }
}
