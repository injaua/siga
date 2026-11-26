<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Módulo Health: fichas_saude, vacinas_alunos, atendimentos_saude.
     */
    public function up(): void
    {
        Schema::create('fichas_saude', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->foreignId('aluno_id')->constrained()->cascadeOnDelete();
            $table->string('grupo_sanguineo', 5)->nullable();
            $table->text('alergias')->nullable();
            $table->text('doencas_cronicas')->nullable();
            $table->text('medicacao')->nullable();
            $table->text('necessidades_especiais')->nullable();
            $table->string('contacto_emergencia_nome')->nullable();
            $table->string('contacto_emergencia_telefone', 30)->nullable();
            $table->text('observacoes')->nullable();
            $table->timestamps();

            $table->unique(['aluno_id']);
        });

        Schema::create('vacinas_alunos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->foreignId('aluno_id')->constrained()->cascadeOnDelete();
            $table->string('vacina', 100);
            $table->string('dose', 30)->nullable();
            $table->date('data')->nullable();
            $table->string('observacoes')->nullable();
            $table->timestamps();
        });

        Schema::create('atendimentos_saude', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->foreignId('aluno_id')->constrained()->cascadeOnDelete();
            $table->dateTime('data_hora');
            $table->text('motivo');
            $table->text('accao')->nullable();
            $table->string('encaminhado_para')->nullable();
            $table->boolean('encarregado_contactado')->default(false);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('atendimentos_saude');
        Schema::dropIfExists('vacinas_alunos');
        Schema::dropIfExists('fichas_saude');
    }
};
