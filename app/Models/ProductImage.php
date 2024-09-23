<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductImage extends Model
{
    use HasFactory;

    protected $table = 'oc_product_image';
    protected $primaryKey = 'image_id'; // Replace with the actual primary key if different
    public $timestamps = false; // Assuming the table does not have timestamps
}
