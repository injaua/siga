<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Módulo Movements/Correspondence: correspondencias.
     */
    public function up(): void
    {
        Schema::create('correspondencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->string('sentido', 10);
            $table->string('numero', 30);
            $table->date('data');
            $table->string('entidade_externa');
            $table->string('assunto');
            $table->string('tipo_documento', 30)->default('oficio');
            $table->string('referencia_externa', 100)->nullable();
            $table->string('prioridade', 10)->default('normal');
            $table->date('prazo')->nullable();
            $table->string('estado', 20)->default('registada');
            $table->text('despacho')->nullable();
            $table->foreignId('encaminhado_para_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ficheiro_path')->nullable();
            $table->string('nome_original')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->unique(['escola_id', 'numero']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('correspondencias');
    }
};
