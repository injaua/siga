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
        Schema::create('notas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aluno_id')->constrained()->cascadeOnDelete();
            $table->foreignId('turma_disciplina_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('trimestre');
            $table->string('tipo', 5);
            $table->unsignedTinyInteger('numero')->default(1);
            $table->decimal('valor', 4, 1);
            $table->timestamps();

            $table->unique(['aluno_id', 'turma_disciplina_id', 'trimestre', 'tipo', 'numero'], 'notas_unicas');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notas');
    }
};
