<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOcProductTable extends Migration
{
    public function up()
    {
        Schema::create('oc_product', function (Blueprint $table) {
            $table->id('product_id');
            $table->decimal('price', 15, 2);
            $table->integer('quantity');
            $table->integer('status');
            $table->string('model');
            $table->string('image');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('oc_product');
    }
}
