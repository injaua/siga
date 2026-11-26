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
        Schema::create('submissoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tarefa_id')->constrained()->cascadeOnDelete();
            $table->foreignId('aluno_id')->constrained()->cascadeOnDelete();
            $table->text('resposta')->nullable();
            $table->string('ficheiro')->nullable();
            $table->string('nome_original')->nullable();
            $table->decimal('nota', 4, 1)->nullable();
            $table->text('feedback')->nullable();
            $table->timestamp('avaliado_em')->nullable();
            $table->timestamps();

            $table->unique(['tarefa_id', 'aluno_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('submissoes');
    }
};
