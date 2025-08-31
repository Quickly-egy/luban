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
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('news_category_id')->constrained('news_categories')->onDelete('cascade');
            $table->string('title');
            $table->text('short_description');
            $table->string('image')->nullable();
            $table->date('publish_date');
            $table->json('tags')->nullable(); // للتاجات المتعددة
            $table->string('publisher_name');
            $table->string('publisher_image')->nullable();
            $table->text('publisher_description')->nullable();
            $table->longText('content'); // محتوى HTML
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('articles');
    }
};
