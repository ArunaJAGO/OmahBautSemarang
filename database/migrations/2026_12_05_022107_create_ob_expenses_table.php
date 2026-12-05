<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
public function up(): void
{
    Schema::create('ob_expenses', function (Blueprint $table) {
        $table->id();
        $table->date('expense_date')->index();
        $table->string('category', 50);
        $table->string('description');
        $table->decimal('amount', 14, 2);
        $table->text('notes')->nullable();
        $table->timestamps();
    });
}

    public function down(): void
    {
        Schema::dropIfExists('ob_expenses');
    }
};
