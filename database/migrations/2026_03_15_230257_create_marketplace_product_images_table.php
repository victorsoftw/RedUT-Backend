<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketplace_product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('marketplace_products')->cascadeOnDelete();
            $table->string('imagen_url');
            $table->tinyInteger('orden')->default(1); // 1-4
            $table->timestamps();
            $table->softDeletes();
            
            $table->index('product_id');
            $table->index('orden');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketplace_product_images');
    }
};