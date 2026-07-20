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
        Schema::create('users', function (Blueprint $table) {
            $table->increments('usu_cod');
            $table->string('usu_name');
            $table->string('usu_cpf');
            $table->string('usu_email');
            $table->string('usu_password');
            $table->tinyInteger('usu_status');
            $table->timestamp('usu_date_created')->nullable();
            
 
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
