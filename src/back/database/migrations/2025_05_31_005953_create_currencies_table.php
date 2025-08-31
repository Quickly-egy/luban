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
        Schema::create('currencies', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // اسم العملة (مثل: دولار أمريكي)
            $table->string('code', 3)->unique(); // رمز العملة (مثل: USD)
            $table->string('symbol', 10); // رمز العملة ($, €, £)
            $table->decimal('exchange_rate', 10, 4); // سعر الصرف مقابل الريال
            $table->boolean('is_active')->default(true); // هل العملة مفعلة
            $table->boolean('is_default')->default(false); // هل هي العملة الافتراضية
            $table->timestamps();

            // Indexes for better performance
            $table->index(['code']);
            $table->index(['is_active']);
            $table->index(['is_default']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('currencies');
    }
};
