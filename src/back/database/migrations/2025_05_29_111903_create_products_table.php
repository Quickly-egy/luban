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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->string('main_image')->nullable();
            $table->json('secondary_images')->nullable();
            $table->decimal('purchase_cost', 10, 2);
            $table->decimal('selling_price', 10, 2);
            $table->decimal('profit_margin', 5, 2)->nullable(); // Calculated automatically
            $table->foreignId('category_id')->constrained('product_categories')->onDelete('cascade');
            $table->foreignId('label_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('tax_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_available')->default(true);
            $table->timestamps();
            
            // Indexes for better performance
            $table->index('is_available');
            $table->index('category_id');
            $table->index('label_id');
            $table->index('selling_price');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('products');
    }
};
