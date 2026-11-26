<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Módulo Admissions: transferencias.
     */
    public function up(): void
    {
        Schema::create('transferencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_origem_id')->constrained('entidades')->cascadeOnDelete();
            $table->foreignId('escola_destino_id')->constrained('entidades')->cascadeOnDelete();
            $table->foreignId('aluno_id')->constrained()->cascadeOnDelete();
            $table->foreignId('matricula_id')->nullable()->constrained()->nullOnDelete();
            $table->string('motivo')->nullable();
            $table->string('estado', 20)->default('pedida');
            $table->foreignId('documento_oficial_id')->nullable()->constrained('documentos_oficiais')->nullOnDelete();
            $table->foreignId('pedido_por')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('decidido_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decidido_em')->nullable();
            $table->string('resposta')->nullable();
            $table->foreignId('aluno_destino_id')->nullable()->constrained('alunos')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transferencias');
    }
};
