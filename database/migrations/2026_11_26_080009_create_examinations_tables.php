<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Módulo Examinations: exames, inscricoes_exames.
     */
    public function up(): void
    {
        Schema::create('exames', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->foreignId('ano_lectivo_id')->constrained('anos_lectivos')->cascadeOnDelete();
            $table->foreignId('disciplina_id')->constrained('disciplinas')->restrictOnDelete();
            $table->unsignedTinyInteger('classe');
            $table->string('epoca', 20)->default('normal');
            $table->date('data');
            $table->time('hora_inicio');
            $table->unsignedSmallInteger('duracao');
            $table->string('sala', 100)->nullable();
            $table->string('estado', 20)->default('agendado');
            $table->text('observacoes')->nullable();
            $table->timestamps();
        });

        Schema::create('exame_vigilantes', function (Blueprint $table) {
            $table->foreignId('exame_id')->constrained('exames')->cascadeOnDelete();
            $table->foreignId('professor_id')->constrained('professores')->cascadeOnDelete();
            $table->primary(['exame_id', 'professor_id']);
        });

        Schema::create('inscricoes_exames', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exame_id')->constrained('exames')->cascadeOnDelete();
            $table->foreignId('aluno_id')->constrained()->cascadeOnDelete();
            $table->boolean('presente')->nullable();
            $table->decimal('nota', 4, 1)->nullable();
            $table->text('ocorrencia')->nullable();
            $table->timestamps();

            $table->unique(['exame_id', 'aluno_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inscricoes_exames');
        Schema::dropIfExists('exame_vigilantes');
        Schema::dropIfExists('exames');
    }
};
