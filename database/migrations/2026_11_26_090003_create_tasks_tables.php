<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Módulo Tasks: tarefas_internas.
     */
    public function up(): void
    {
        Schema::create('tarefas_internas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->string('titulo');
            $table->text('descricao')->nullable();
            $table->foreignId('responsavel_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('criado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->string('prioridade', 10)->default('normal');
            $table->date('prazo')->nullable();
            $table->string('estado', 20)->default('pendente');
            $table->dateTime('concluida_em')->nullable();
            $table->text('notas')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tarefas_internas');
    }
};
