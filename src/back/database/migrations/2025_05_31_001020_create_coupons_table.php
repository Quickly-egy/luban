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
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // كود الكوبون
            $table->string('name'); // اسم الكوبون
            $table->text('description')->nullable(); // وصف الكوبون
            
            // نطاق الكوبون
            $table->enum('scope', ['all_products', 'specific_product']); // لكل المنتجات أو منتج محدد
            $table->foreignId('product_id')->nullable()->constrained()->onDelete('cascade'); // المنتج المحدد (إذا كان النطاق محدد)
            
            // نوع الخصم
            $table->enum('discount_type', ['percentage', 'fixed']); // نسبة مئوية أو مبلغ ثابت
            $table->decimal('discount_value', 10, 2); // قيمة الخصم
            $table->decimal('minimum_order_amount', 10, 2)->nullable(); // الحد الأدنى لمبلغ الطلب
            $table->decimal('maximum_discount_amount', 10, 2)->nullable(); // الحد الأقصى لمبلغ الخصم
            
            // إعدادات الاستخدام
            $table->integer('usage_limit')->nullable(); // عدد مرات الاستخدام المسموح
            $table->integer('usage_count')->default(0); // عدد مرات الاستخدام الحالي
            $table->integer('usage_limit_per_client')->nullable(); // عدد مرات الاستخدام لكل عميل
            
            // إعدادات التوقيت
            $table->dateTime('starts_at')->nullable(); // تاريخ بداية صلاحية الكوبون
            $table->dateTime('expires_at')->nullable(); // تاريخ انتهاء صلاحية الكوبون
            
            // حالة الكوبون
            $table->boolean('is_active')->default(true); // نشط/غير نشط
            
            $table->timestamps();
            
            // فهارس للأداء
            $table->index(['code', 'is_active']);
            $table->index(['product_id', 'is_active']);
            $table->index(['starts_at', 'expires_at', 'is_active']);
            $table->index('scope');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('coupons');
    }
}; 