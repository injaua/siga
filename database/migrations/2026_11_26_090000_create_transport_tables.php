<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Módulo Transport: viaturas, rotas_transporte, inscricoes_transporte.
     */
    public function up(): void
    {
        Schema::create('viaturas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->string('matricula', 20);
            $table->string('marca', 60)->nullable();
            $table->string('modelo', 60)->nullable();
            $table->unsignedSmallInteger('lotacao');
            $table->string('estado', 20)->default('operacional');
            $table->date('seguro_valido_ate')->nullable();
            $table->date('inspeccao_valida_ate')->nullable();
            $table->text('observacoes')->nullable();
            $table->timestamps();

            $table->unique(['escola_id', 'matricula']);
        });

        Schema::create('rotas_transporte', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->string('nome');
            $table->foreignId('viatura_id')->nullable()->constrained('viaturas')->nullOnDelete();
            $table->foreignId('motorista_id')->nullable()->constrained('funcionarios')->nullOnDelete();
            $table->string('turno', 20)->nullable();
            $table->time('hora_partida')->nullable();
            $table->time('hora_regresso')->nullable();
            $table->text('paragens')->nullable();
            $table->decimal('valor_mensal', 14, 2)->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('inscricoes_transporte', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->foreignId('rota_id')->constrained('rotas_transporte')->cascadeOnDelete();
            $table->foreignId('aluno_id')->constrained()->cascadeOnDelete();
            $table->string('paragem')->nullable();
            $table->string('estado', 20)->default('activa');
            $table->timestamps();

            $table->unique(['rota_id', 'aluno_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inscricoes_transporte');
        Schema::dropIfExists('rotas_transporte');
        Schema::dropIfExists('viaturas');
    }
};
