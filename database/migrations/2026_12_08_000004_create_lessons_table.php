<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lessons', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('journal_id')->constrained()->cascadeOnDelete();
            $table->date('held_on');
            $table->string('type', 16);
            $table->string('topic');
            $table->text('homework')->nullable();
            $table->timestamps();

            $table->index(['journal_id', 'held_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lessons');
    }
};
