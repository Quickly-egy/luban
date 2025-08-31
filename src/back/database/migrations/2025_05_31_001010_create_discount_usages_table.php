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
        Schema::create('discount_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('discount_id')->constrained()->onDelete('cascade'); // الخصم المستخدم
            $table->foreignId('client_id')->constrained()->onDelete('cascade'); // العميل الذي استخدم الخصم
            $table->foreignId('order_id')->constrained()->onDelete('cascade'); // الطلب المرتبط
            $table->integer('quantity_used'); // الكمية المستخدمة
            $table->decimal('discount_amount', 10, 2); // مبلغ الخصم المطبق
            $table->timestamps();
            
            // فهارس للأداء
            $table->index(['discount_id', 'client_id']);
            $table->index('order_id');
            $table->unique(['discount_id', 'order_id']); // منع استخدام نفس الخصم أكثر من مرة في نفس الطلب
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('discount_usages');
    }
}; 