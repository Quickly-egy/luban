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
        Schema::table('orders', function (Blueprint $table) {
            // إضافة حقول الشحن الخارجي
            $table->string('external_order_ref')->nullable()->comment('مرجع الطلب في شركة الشحن');
            $table->string('external_awb_number')->nullable()->comment('رقم الشحنة في شركة الشحن');
            $table->string('external_item_awb_number')->nullable()->comment('رقم عنصر الشحنة');
            $table->string('external_reference_id')->nullable()->comment('رقم المرجع الخارجي');
            $table->string('consignment_number')->nullable()->comment('رقم البوليصة');
            $table->json('external_shipping_details')->nullable()->comment('تفاصيل الشحن الخارجي كاملة');
            $table->string('external_request_id')->nullable()->comment('معرف طلب الشركة الخارجية');
            $table->timestamp('shipped_at')->nullable()->comment('تاريخ الشحن');
            
            // إضافة indexes للبحث السريع
            $table->index('external_order_ref');
            $table->index('external_awb_number');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['external_order_ref']);
            $table->dropIndex(['external_awb_number']);
            
            $table->dropColumn([
                'external_order_ref',
                'external_awb_number',
                'external_item_awb_number',
                'external_reference_id',
                'consignment_number',
                'external_shipping_details',
                'external_request_id',
                'shipped_at'
            ]);
        });
    }
};
