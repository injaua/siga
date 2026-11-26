<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Módulo Admissions: pré-inscrições online e os seus documentos.
     */
    public function up(): void
    {
        Schema::create('pre_inscricoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->string('numero', 20);
            $table->string('codigo', 20)->unique();
            $table->string('nome');
            $table->date('data_nascimento');
            $table->string('sexo', 1);
            $table->string('bi', 30)->nullable();
            $table->string('naturalidade')->nullable();
            $table->string('morada')->nullable();
            $table->unsignedTinyInteger('classe');
            $table->string('turno', 20)->nullable();
            $table->string('escola_anterior')->nullable();
            $table->string('encarregado_nome');
            $table->string('encarregado_contacto', 30);
            $table->string('encarregado_email')->nullable();
            $table->text('observacoes')->nullable();
            $table->string('estado', 20)->default('submetida');
            $table->text('notas_internas')->nullable();
            $table->foreignId('aluno_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('decidido_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decidido_em')->nullable();
            $table->timestamps();

            $table->unique(['escola_id', 'numero']);
        });

        Schema::create('documentos_pre_inscricao', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pre_inscricao_id')->constrained('pre_inscricoes')->cascadeOnDelete();
            $table->string('nome');
            $table->string('caminho');
            $table->unsignedBigInteger('tamanho')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documentos_pre_inscricao');
        Schema::dropIfExists('pre_inscricoes');
    }
};
