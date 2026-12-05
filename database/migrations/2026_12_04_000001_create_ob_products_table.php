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
        Schema::create('ob_products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category', 50)->index();
            $table->string('brand');
            $table->string('brand_tag', 100)->nullable();
            $table->string('head_style')->nullable();
            $table->text('description')->nullable();
            $table->json('specifications')->nullable();
            $table->enum('stock_status', ['ready', 'menipis', 'habis'])->default('ready');
            $table->decimal('avg_cost_price', 12, 2)->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ob_products');
    }
};
