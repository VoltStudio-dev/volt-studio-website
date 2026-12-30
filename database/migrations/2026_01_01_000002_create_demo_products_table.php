<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_products', function (Blueprint $table): void {
            $table->id();
            $table->string('sku', 40)->unique();
            $table->string('name', 180);
            $table->string('category', 40)->index();
            $table->string('unit', 20)->default('kom');
            $table->decimal('unit_price_bam', 10, 2);
            $table->decimal('unit_cost_bam', 10, 2);
            $table->unsignedInteger('stock_quantity')->default(0)->index();
            $table->unsignedInteger('reorder_level')->default(5);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_products');
    }
};
