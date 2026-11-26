<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Módulo Discipline: ocorrencias_disciplinares.
     */
    public function up(): void
    {
        Schema::create('ocorrencias_disciplinares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->foreignId('aluno_id')->constrained()->cascadeOnDelete();
            $table->date('data');
            $table->string('tipo', 20);
            $table->string('gravidade', 20)->nullable();
            $table->text('descricao');
            $table->string('local')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('medida', 30)->nullable();
            $table->text('medida_descricao')->nullable();
            $table->date('medida_inicio')->nullable();
            $table->date('medida_fim')->nullable();
            $table->string('estado', 20)->default('aberta');
            $table->timestamp('encarregado_notificado_em')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ocorrencias_disciplinares');
    }
};
