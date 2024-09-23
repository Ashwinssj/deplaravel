<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CategoryDescription extends Model
{
    protected $table = 'oc_category_description';

    protected $fillable = [
        'category_id',
        'name',
    ];
}
