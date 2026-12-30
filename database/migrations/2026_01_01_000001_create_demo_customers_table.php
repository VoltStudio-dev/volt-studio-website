<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_customers', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 160);
            $table->string('city', 80);
            $table->string('address', 255)->nullable();
            $table->string('contact_person', 120)->nullable();
            $table->string('email', 160)->nullable();
            $table->string('phone', 40)->nullable();
            $table->timestamps();

            $table->index('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_customers');
    }
};
