<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 30)->unique();
            $table->enum('type', ['expense', 'income'])->default('expense');
            $table->unsignedBigInteger('monthly_budget')->default(0);
            $table->string('keywords', 500)->nullable()->comment('Kata kunci dipisah koma untuk pencocokan pesan bot');
            $table->string('color', 7)->nullable();
            $table->string('icon', 16)->nullable();
            $table->boolean('is_fallback')->default(false)->comment('Dipakai bila pesan tidak cocok kategori mana pun');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
