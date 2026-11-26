<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Grelha horária: em que dia e tempo lectivo cada disciplina é dada a cada turma.
     */
    public function up(): void
    {
        Schema::create('horarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('turma_id')->constrained()->cascadeOnDelete();
            $table->foreignId('turma_disciplina_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('dia_semana');
            $table->foreignId('tempo_lectivo_id')->constrained('tempos_lectivos')->restrictOnDelete();
            $table->string('sala', 30)->nullable();
            $table->timestamps();
            $table->unique(['turma_id', 'dia_semana', 'tempo_lectivo_id']);
            $table->index(['dia_semana', 'tempo_lectivo_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('horarios');
    }
};
