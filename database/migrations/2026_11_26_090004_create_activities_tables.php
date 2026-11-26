<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Módulo Activities: actividades.
     */
    public function up(): void
    {
        Schema::create('actividades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->string('titulo');
            $table->string('tipo', 20)->default('cultural');
            $table->text('descricao')->nullable();
            $table->foreignId('responsavel_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('inicio');
            $table->dateTime('fim')->nullable();
            $table->string('local')->nullable();
            $table->decimal('orcamento', 14, 2)->nullable();
            $table->string('estado', 20)->default('planeada');
            $table->text('relatorio')->nullable();
            $table->timestamps();
        });

        Schema::create('actividade_participantes', function (Blueprint $table) {
            $table->foreignId('actividade_id')->constrained('actividades')->cascadeOnDelete();
            $table->foreignId('aluno_id')->constrained()->cascadeOnDelete();
            $table->primary(['actividade_id', 'aluno_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('actividade_participantes');
        Schema::dropIfExists('actividades');
    }
};
