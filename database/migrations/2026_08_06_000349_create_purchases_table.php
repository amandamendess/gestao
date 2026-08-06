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
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->unsignedBigInteger('supplier_id');
            $table->string('status', 30)->default('draft');
            $table->string('payment_status', 30)->default('pending');
            $table->date('purchase_date');
            $table->date('expected_delivery_date')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount', 15, 2)->default(0);
            $table->decimal('surcharge', 15, 2)->default(0);
            $table->decimal('freight', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);
            $table->decimal('amount_paid', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason', 1000)->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('received_by')->nullable();
            $table->unsignedInteger('cancelled_by')->nullable();
            $table->timestamps();

            $table->index('number');
            $table->index('supplier_id');
            $table->index('status');
            $table->index('payment_status');
            $table->index('purchase_date');
            $table->index('expected_delivery_date');
            $table->index('created_at');

            $table->foreign('supplier_id')->references('id')->on('suppliers')->restrictOnDelete();
            $table->foreign('created_by')->references('usu_cod')->on('users')->nullOnDelete();
            $table->foreign('updated_by')->references('usu_cod')->on('users')->nullOnDelete();
            $table->foreign('received_by')->references('usu_cod')->on('users')->nullOnDelete();
            $table->foreign('cancelled_by')->references('usu_cod')->on('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchases');
    }
};
