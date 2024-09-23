<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductAttribute extends Model
{
    use HasFactory;

    protected $table = 'oc_product_attribute';
    public $timestamps = false;

    public function attributeDescription()
    {
        return $this->belongsTo(AttributeDescription::class, 'attribute_id', 'attribute_id');
    }
}
