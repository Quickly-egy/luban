<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('client_id');
            $table->unsignedBigInteger('product_id');
            $table->integer('quantity')->default(1);
            $table->decimal('unit_price', 10, 2); // سعر الوحدة وقت الإضافة
            $table->decimal('total_price', 10, 2); // السعر الإجمالي (unit_price * quantity)
            $table->timestamps();

            // Foreign key constraints
            $table->foreign('client_id')->references('id')->on('clients')->onDelete('cascade');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');

            // Unique constraint - منع تكرار نفس المنتج للعميل الواحد في السلة
            $table->unique(['client_id', 'product_id']);

            // Indexes for better performance
            $table->index(['client_id']);
            $table->index(['product_id']);
            $table->index(['client_id', 'created_at']); // للترتيب حسب تاريخ الإضافة
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('carts');
    }
};
