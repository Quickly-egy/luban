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
        Schema::create('product_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->onDelete('cascade');
            $table->foreignId('customer_id')->nullable()->constrained('clients')->onDelete('cascade');
            $table->text('comment');
            $table->integer('rating')->unsigned()->comment('Rating from 1 to 5 stars');
            $table->boolean('is_active')->default(false)->comment('Whether the review is approved by admin');
            $table->boolean('is_admin_review')->default(false)->comment('Whether this review was added by admin');
            $table->timestamps();
            
            // Indexes
            $table->index(['product_id', 'is_active']);
            $table->index(['customer_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function reverse(): void
    {
        Schema::dropIfExists('product_reviews');
    }
};
