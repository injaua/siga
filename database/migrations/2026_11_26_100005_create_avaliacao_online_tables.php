<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Módulo Assessments: questoes, questionarios, tentativas_questionario.
     */
    public function up(): void
    {
        Schema::create('questoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->foreignId('disciplina_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('classe')->nullable();
            $table->string('tipo', 30);
            $table->text('enunciado');
            $table->json('opcoes')->nullable();
            $table->text('resposta')->nullable();
            $table->decimal('cotacao', 5, 2)->default(1);
            $table->string('tema')->nullable();
            $table->string('dificuldade', 10)->nullable();
            $table->boolean('partilhada')->default(false);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('questionarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->foreignId('turma_disciplina_id')->constrained()->cascadeOnDelete();
            $table->string('titulo');
            $table->text('instrucoes')->nullable();
            $table->dateTime('inicio');
            $table->dateTime('fim');
            $table->unsignedSmallInteger('duracao_minutos')->nullable();
            $table->boolean('baralhar')->default(false);
            $table->boolean('mostrar_resultado')->default(true);
            $table->boolean('publicado')->default(false);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('questionario_questao', function (Blueprint $table) {
            $table->id();
            $table->foreignId('questionario_id')->constrained()->cascadeOnDelete();
            $table->foreignId('questao_id')->constrained('questoes')->cascadeOnDelete();
            $table->unsignedSmallInteger('ordem')->default(0);
            $table->decimal('cotacao', 5, 2)->nullable();

            $table->unique(['questionario_id', 'questao_id']);
        });

        Schema::create('tentativas_questionario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->foreignId('questionario_id')->constrained()->cascadeOnDelete();
            $table->foreignId('aluno_id')->constrained()->cascadeOnDelete();
            $table->timestamp('iniciada_em');
            $table->timestamp('limite_em')->nullable();
            $table->timestamp('submetida_em')->nullable();
            $table->json('ordem')->nullable();
            $table->json('respostas')->nullable();
            $table->json('correccoes')->nullable();
            $table->decimal('pontos', 6, 2)->nullable();
            $table->decimal('total', 6, 2)->nullable();
            $table->decimal('nota', 4, 1)->nullable();
            $table->boolean('pendente_correcao')->default(false);
            $table->timestamps();

            $table->unique(['questionario_id', 'aluno_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tentativas_questionario');
        Schema::dropIfExists('questionario_questao');
        Schema::dropIfExists('questionarios');
        Schema::dropIfExists('questoes');
    }
};
