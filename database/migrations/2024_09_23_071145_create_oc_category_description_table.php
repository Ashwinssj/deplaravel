<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOcCategoryDescriptionTable extends Migration
{
    public function up()
    {
        Schema::create('oc_category_description', function (Blueprint $table) {
            $table->id('category_id');
            $table->string('name');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('oc_category_description');
    }
}
