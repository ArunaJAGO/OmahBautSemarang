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
        Schema::create('ob_stock_ins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('ob_products')->cascadeOnDelete();
            $table->decimal('quantity', 12, 2);
            $table->string('unit', 50)->default('pcs');
            $table->decimal('unit_cost', 14, 2);
            $table->date('stocked_at')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ob_stock_ins');
    }
};
