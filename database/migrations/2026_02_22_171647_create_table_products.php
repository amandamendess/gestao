<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->increments('prod_cod');
            $table->integer('usu_cod')->unsigned();
            $table->string('prod_name');
            $table->text('prod_description')->nullable();
            $table->decimal('prod_price', 8, 2);
            $table->tinyInteger('prod_status');
            $table->integer('prod_quantity');
            $table->timestamp('prod_date_created')->useCurrent();
            $table->foreign('usu_cod')->references('usu_cod')->on('users')->onDelete('cascade');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
