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
        Schema::create('discounts', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // اسم العرض
            $table->text('description')->nullable(); // وصف العرض
            $table->foreignId('product_id')->constrained()->onDelete('cascade'); // المنتج المرتبط بالخصم
            $table->json('hashtags')->nullable(); // الهاشتاغات (اختياري)
            
            // نوع الخصم
            $table->enum('discount_type', ['percentage', 'fixed']); // نسبة مئوية أو مبلغ ثابت
            $table->decimal('discount_value', 10, 2); // قيمة الخصم
            
            // إعدادات التوقيت
            $table->enum('timing_type', ['permanent', 'scheduled']); // دائم أو محدد الوقت
            $table->dateTime('start_at')->nullable(); // بداية العرض (للمحدد الوقت)
            $table->dateTime('end_at')->nullable(); // نهاية العرض (للمحدد الوقت)
            
            // إعدادات الكمية (اختياري)
            $table->integer('available_quantity')->nullable(); // الكمية المتاحة
            $table->integer('used_quantity')->default(0); // الكمية المستخدمة
            
            // حالة العرض
            $table->boolean('is_active')->default(true); // نشط/غير نشط
            $table->boolean('auto_deactivate')->default(false); // إيقاف تلقائي عند انتهاء الكمية
            
            $table->timestamps();
            
            // فهارس للأداء
            $table->index(['product_id', 'is_active']);
            $table->index(['timing_type', 'start_at', 'end_at']);
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('discounts');
    }
}; 