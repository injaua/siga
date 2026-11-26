<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Planificação pedagógica: programas de ensino, planos analíticos (por trimestre), planos
     * quinzenais (duas semanas) e planos de aula (do professor, para uma ou mais turmas). Todos têm
     * um cabeçalho, um texto e uma tabela (linhas), preenchidos num formulário ou a partir de um
     * ficheiro Word ou PDF. Os coordenadores de ciclo e de classe e os delegados de disciplina
     * ficam registados com o seu âmbito.
     */
    public function up(): void
    {
        Schema::create('planificacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->string('tipo', 20);
            $table->foreignId('ano_lectivo_id')->nullable()->constrained('anos_lectivos')->nullOnDelete();
            $table->unsignedTinyInteger('classe');
            $table->foreignId('disciplina_id')->constrained('disciplinas')->restrictOnDelete();
            $table->unsignedTinyInteger('trimestre')->nullable();
            $table->date('data_inicio')->nullable();
            $table->date('data_fim')->nullable();
            $table->foreignId('plano_pai_id')->nullable()->constrained('planificacoes')->nullOnDelete();
            $table->foreignId('professor_id')->nullable()->constrained('professores')->nullOnDelete();
            $table->date('data')->nullable();
            $table->time('hora_inicio')->nullable();
            $table->unsignedSmallInteger('duracao')->nullable();
            $table->string('titulo');
            $table->json('cabecalho')->nullable();
            $table->longText('texto')->nullable();
            $table->json('campos')->nullable();
            $table->json('linhas')->nullable();
            $table->string('origem', 20)->default('formulario');
            $table->string('ficheiro_path')->nullable();
            $table->string('ficheiro_nome')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['escola_id', 'tipo', 'classe', 'disciplina_id']);
        });

        Schema::create('planificacao_turma', function (Blueprint $table) {
            $table->id();
            $table->foreignId('planificacao_id')->constrained('planificacoes')->cascadeOnDelete();
            $table->foreignId('turma_id')->constrained('turmas')->cascadeOnDelete();

            $table->unique(['planificacao_id', 'turma_id']);
        });

        Schema::create('funcoes_pedagogicas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('funcao', 30);
            $table->string('nivel', 20)->nullable();
            $table->unsignedTinyInteger('ciclo')->nullable();
            $table->unsignedTinyInteger('classe')->nullable();
            $table->foreignId('disciplina_id')->nullable()->constrained('disciplinas')->cascadeOnDelete();
            $table->timestamps();

            $table->index(['escola_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('funcoes_pedagogicas');
        Schema::dropIfExists('planificacao_turma');
        Schema::dropIfExists('planificacoes');
    }
};
