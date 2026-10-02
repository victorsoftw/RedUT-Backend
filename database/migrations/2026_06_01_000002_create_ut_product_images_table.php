<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ut_product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('ut_products')->cascadeOnDelete();
            $table->string('imagen_url');
            $table->integer('orden')->default(0);
            $table->timestamps();
            $table->index(['product_id', 'orden']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ut_product_images');
    }
};
