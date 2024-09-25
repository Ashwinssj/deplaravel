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
        Schema::create('oc_customer', function (Blueprint $table) {
            $table->id('customer_id');
            $table->integer('customer_group_id')->nullable(false);
            $table->integer('store_id')->nullable(false)->default(0);
            $table->integer('language_id')->nullable(false);
            $table->string('firstname', 32)->nullable(false);
            $table->string('lastname', 32)->nullable(false);
            $table->string('email', 96)->nullable(false);
            $table->string('telephone', 32)->nullable(false);
            $table->string('fax', 32)->nullable(false);
            $table->string('password', 40)->nullable(false);
            $table->string('salt', 9)->nullable(false);
            $table->text('cart')->nullable(true);
            $table->text('wishlist')->nullable(true);
            $table->tinyInteger('newsletter')->nullable(false)->default(0);
            $table->integer('address_id')->nullable(false)->default(0);
            $table->text('custom_field')->nullable(false);
            $table->string('ip', 40)->nullable(false);
            $table->tinyInteger('status')->nullable(false);
            $table->tinyInteger('safe')->nullable(false);
            $table->text('token')->nullable(false);
            $table->string('code', 40)->nullable(false);
            $table->dateTime('date_added')->nullable(false);
            $table->longText('img')->nullable(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('oc_customer');
    }
};
