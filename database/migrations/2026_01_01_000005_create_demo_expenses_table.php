<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_expenses', function (Blueprint $table): void {
            $table->id();
            $table->date('expense_date')->index();
            $table->string('category', 40);
            $table->string('title', 180);
            $table->decimal('amount_bam', 10, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_expenses');
    }
};
