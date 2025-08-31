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
        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('transfer_code')->unique()->comment('كود التحويل المميز');
            $table->foreignId('product_id')->constrained()->onDelete('cascade')->comment('المنتج المحول');
            $table->foreignId('from_warehouse_id')->constrained('warehouses')->onDelete('cascade')->comment('المخزن المصدر');
            $table->foreignId('to_warehouse_id')->constrained('warehouses')->onDelete('cascade')->comment('المخزن المستقبل');
            $table->integer('quantity')->unsigned()->comment('الكمية المحولة');
            $table->enum('transfer_type', ['partial', 'full'])->comment('نوع التحويل: جزئي أو كامل');
            $table->text('notes')->nullable()->comment('ملاحظات التحويل');
            $table->enum('status', ['pending', 'completed', 'cancelled'])->default('pending')->comment('حالة التحويل');
            $table->timestamp('transferred_at')->nullable()->comment('تاريخ تنفيذ التحويل');
            $table->timestamps();
            
            // Indexes للبحث السريع
            $table->index(['from_warehouse_id', 'to_warehouse_id']);
            $table->index(['product_id', 'status']);
            $table->index('transfer_code');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_transfers');
    }
};
