<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class login extends Model
{
    use HasFactory;

    protected $table = 'oc_customer';
    protected $primaryKey = 'customer_id';

    protected $fillable = [
        'firstname',
        'lastname',
        'email',
        'password',
        'salt',
        'token',
    ];
    
    protected $hidden = [
        'password',
        'salt',
    ];
}
