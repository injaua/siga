<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Módulo Accounting: contas_contabilisticas, lancamentos, lancamento_linhas.
     */
    public function up(): void
    {
        Schema::create('contas_contabilisticas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->string('codigo', 20);
            $table->string('nome');
            $table->string('tipo', 10);
            $table->boolean('sistema')->default(false);
            $table->timestamps();

            $table->unique(['escola_id', 'codigo']);
        });

        Schema::create('lancamentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->unsignedInteger('numero');
            $table->date('data');
            $table->string('descricao');
            $table->nullableMorphs('origem');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->unique(['escola_id', 'numero']);
        });

        Schema::create('lancamento_linhas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lancamento_id')->constrained('lancamentos')->cascadeOnDelete();
            $table->foreignId('conta_id')->constrained('contas_contabilisticas')->restrictOnDelete();
            $table->decimal('debito', 14, 2)->default(0);
            $table->decimal('credito', 14, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lancamento_linhas');
        Schema::dropIfExists('lancamentos');
        Schema::dropIfExists('contas_contabilisticas');
    }
};
