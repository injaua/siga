<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Módulo OfficialDocuments: modelos_documento, pedidos_documento, documentos_oficiais.
     */
    public function up(): void
    {
        Schema::create('modelos_documento', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->string('tipo', 40);
            $table->string('titulo');
            $table->longText('corpo');
            $table->text('rodape')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique(['escola_id', 'tipo']);
        });

        Schema::create('pedidos_documento', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->foreignId('aluno_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('tipo', 40);
            $table->string('finalidade')->nullable();
            $table->text('observacoes')->nullable();
            $table->string('estado', 20)->default('pendente');
            $table->text('resposta')->nullable();
            $table->foreignId('tratado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('documento_oficial_id')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('documentos_oficiais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->string('numero', 30);
            $table->string('tipo', 40);
            $table->string('titulo');
            $table->foreignId('aluno_id')->constrained()->restrictOnDelete();
            $table->foreignId('matricula_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('pedido_id')->nullable()->constrained('pedidos_documento')->nullOnDelete();
            $table->longText('conteudo');
            $table->json('dados')->nullable();
            $table->string('codigo', 20)->unique();
            $table->string('estado', 20)->default('por_aprovar');
            $table->foreignId('emitido_por')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('aprovado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('aprovado_em')->nullable();
            $table->timestamp('anulado_em')->nullable();
            $table->string('motivo_anulacao')->nullable();
            $table->timestamps();

            $table->unique(['escola_id', 'numero']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documentos_oficiais');
        Schema::dropIfExists('pedidos_documento');
        Schema::dropIfExists('modelos_documento');
    }
};
