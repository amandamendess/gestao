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
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('product_id');
            $table->string('type', 20);
            $table->decimal('quantity', 15, 3);
            $table->decimal('previous_stock', 15, 3);
            $table->decimal('new_stock', 15, 3);
            $table->decimal('unit_cost', 15, 2)->nullable();
            $table->string('reason', 255);
            $table->text('notes')->nullable();
            $table->string('source_type', 100)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamps();

            $table->index('product_id');
            $table->index('type');
            $table->index('created_at');
            $table->index(['source_type', 'source_id']);
            $table->index('created_by');

            $table->foreign('product_id')->references('prod_cod')->on('products')->cascadeOnDelete();
            $table->foreign('created_by')->references('usu_cod')->on('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
