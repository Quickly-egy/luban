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
        Schema::create('coupon_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupon_id')->constrained()->onDelete('cascade'); // الكوبون المستخدم
            $table->foreignId('client_id')->constrained()->onDelete('cascade'); // العميل الذي استخدم الكوبون
            $table->foreignId('order_id')->constrained()->onDelete('cascade'); // الطلب المرتبط
            $table->decimal('order_amount', 10, 2); // قيمة الطلب قبل الخصم
            $table->decimal('discount_amount', 10, 2); // مبلغ الخصم المطبق
            $table->decimal('final_amount', 10, 2); // قيمة الطلب بعد الخصم
            $table->timestamps();
            
            // فهارس للأداء
            $table->index(['coupon_id', 'client_id']);
            $table->index('order_id');
            $table->unique(['coupon_id', 'order_id']); // منع استخدام نفس الكوبون أكثر من مرة في نفس الطلب
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('coupon_usages');
    }
}; 