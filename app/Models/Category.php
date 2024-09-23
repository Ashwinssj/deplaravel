<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $table = 'oc_category';

    protected $fillable = [
        'parent_id',
        'status',
        'sort_order',
    ];

    public function description()
    {
        return $this->hasOne(CategoryDescription::class, 'category_id');
    }

    public function products()
    {
        return $this->hasMany(ProductToCategory::class, 'category_id');
    }
}
