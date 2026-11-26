<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Módulo Boarding: quartos_internato, alojamentos_internato, saidas_internato, supervisoes_internato.
     */
    public function up(): void
    {
        Schema::create('quartos_internato', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->string('nome', 60);
            $table->string('bloco', 60)->nullable();
            $table->unsignedSmallInteger('capacidade');
            $table->string('sexo', 1)->nullable();
            $table->boolean('activo')->default(true);
            $table->string('observacoes')->nullable();
            $table->timestamps();

            $table->unique(['escola_id', 'nome']);
        });

        Schema::create('alojamentos_internato', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->foreignId('quarto_id')->constrained('quartos_internato')->cascadeOnDelete();
            $table->foreignId('aluno_id')->constrained()->cascadeOnDelete();
            $table->string('cama', 20)->nullable();
            $table->date('data_entrada');
            $table->date('data_saida')->nullable();
            $table->string('estado', 20)->default('activo');
            $table->string('observacoes')->nullable();
            $table->timestamps();
        });

        Schema::create('saidas_internato', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->foreignId('aluno_id')->constrained()->cascadeOnDelete();
            $table->dateTime('saida_em');
            $table->dateTime('regresso_previsto')->nullable();
            $table->dateTime('regresso_em')->nullable();
            $table->string('motivo');
            $table->string('autorizado_por')->nullable();
            $table->string('acompanhante')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('supervisoes_internato', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->date('data');
            $table->string('area', 60);
            $table->string('estado', 20)->default('conforme');
            $table->text('observacoes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supervisoes_internato');
        Schema::dropIfExists('saidas_internato');
        Schema::dropIfExists('alojamentos_internato');
        Schema::dropIfExists('quartos_internato');
    }
};
