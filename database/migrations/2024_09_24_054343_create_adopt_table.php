<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::create('adopt', function (Blueprint $table) {
            $table->id('adopt_id');
            $table->increments('c_id')->autoIncrement();
            $table->tinyInteger('petFlag')->nullable(false)->comment('1:Pet,2:adoption,3:removed');
            $table->longText('img1')->nullable(false);
            $table->longText('img2')->nullable(false);
            $table->longText('img3')->nullable(false);
            $table->longText('img4')->nullable(false);
            $table->text('img5')->nullable(false);
            $table->text('img6')->nullable(false);
            $table->string('name', 100)->nullable(false);
            $table->string('animal_typ', 40)->nullable(false);
            $table->string('animalTypeName', 60)->nullable(false);
            $table->integer('gender')->nullable(false)->comment('1:male,2:female');
            $table->date('dob')->nullable(false);
            $table->string('breed', 40)->nullable(false);
            $table->string('breedName', 50)->nullable(false);
            $table->string('color', 100)->nullable(false);
            $table->string('anti_rbs', 30)->nullable(true);
            $table->string('viral', 30)->nullable(true);
            $table->text('note')->nullable(false);
            $table->string('city', 255)->nullable(false);
            $table->integer('city_id')->nullable(false);
            $table->double('longitude')->nullable(false);
            $table->double('latitude')->nullable(false);
            $table->timestamp('date_added')->useCurrent()->nullable(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('adopt');
    }
};
