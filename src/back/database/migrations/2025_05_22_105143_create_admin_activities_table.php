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
        Schema::create('admin_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained()->onDelete('cascade');
            $table->string('action');  // نوع العملية (إضافة، تعديل، حذف، إلخ)
            $table->string('module');  // الوحدة التي تمت عليها العملية (أدمن، صلاحية، دور، إلخ)
            $table->unsignedBigInteger('record_id')->nullable();  // معرف السجل الذي تمت عليه العملية
            $table->json('old_values')->nullable();  // القيم القديمة قبل التعديل
            $table->json('new_values')->nullable();  // القيم الجديدة بعد التعديل
            $table->string('ip_address');  // عنوان IP
            $table->text('user_agent')->nullable();  // معلومات المتصفح
            $table->timestamp('created_at');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('admin_activities');
    }
};
