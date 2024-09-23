<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOcProductDiscountTable extends Migration
{
    public function up()
    {
        Schema::create('oc_product_discount', function (Blueprint $table) {
            $table->id();
            $table->integer('product_id');
            $table->decimal('price', 15, 2);
            $table->date('date_start');
            $table->date('date_end');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('oc_product_discount');
    }
}
