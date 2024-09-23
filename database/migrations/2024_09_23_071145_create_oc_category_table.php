<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOcCategoryTable extends Migration
{
    public function up()
    {
        Schema::create('oc_category', function (Blueprint $table) {
            $table->id('category_id');
            $table->integer('image');
            $table->integer('parent_id');
            $table->integer('top');
            $table->integer('column');
            $table->integer('sort_order');
            $table->integer('status');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('oc_category');
    }
}
