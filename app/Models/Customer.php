<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Customer extends Authenticatable
{
    use HasFactory;

    protected $table = 'oc_customer';  // Defines the table name

    protected $primaryKey = 'customer_id'; // Defines the primary key

    // Define which fields can be mass-assigned
    protected $fillable = [
        'firstname',
        'lastname',
        'email',
        'password',
        'salt',
        'telephone'
    ];

    // Hide the password and salt fields when serializing the model
    protected $hidden = [
        'password',
        'salt'
    ];

    // Disable timestamps if you don't want to use created_at and updated_at fields
    public $timestamps = true;
}
