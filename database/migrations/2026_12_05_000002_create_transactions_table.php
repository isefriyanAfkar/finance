<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('type', ['expense', 'income']);
            $table->unsignedBigInteger('amount');
            $table->string('note', 250)->nullable();
            $table->dateTime('occurred_at');
            $table->string('source', 20)->default('web');
            $table->string('raw_text', 500)->nullable();
            $table->timestamps();

            $table->index(['occurred_at', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
