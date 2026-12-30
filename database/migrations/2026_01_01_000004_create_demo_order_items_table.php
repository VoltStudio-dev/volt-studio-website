<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('demo_orders')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('demo_products')->onDelete('restrict');
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price_bam', 10, 2);
            $table->timestamps();

            $table->unique(['order_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_order_items');
    }
};
