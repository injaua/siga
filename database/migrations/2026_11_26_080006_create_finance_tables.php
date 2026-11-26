<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Módulo Finance: rubricas, cobrancas, pagamentos.
     */
    public function up(): void
    {
        Schema::create('rubricas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->string('nome');
            $table->string('tipo', 20)->default('propina');
            $table->decimal('valor', 14, 2);
            $table->string('periodicidade', 20)->default('mensal');
            $table->unsignedTinyInteger('classe')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('cobrancas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->foreignId('aluno_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rubrica_id')->nullable()->constrained('rubricas')->nullOnDelete();
            $table->string('descricao');
            $table->string('referencia', 20)->nullable();
            $table->decimal('valor', 14, 2);
            $table->decimal('valor_pago', 14, 2)->default(0);
            $table->date('vencimento');
            $table->string('estado', 20)->default('pendente');
            $table->timestamps();

            $table->unique(['aluno_id', 'rubrica_id', 'referencia']);
        });

        Schema::create('pagamentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->foreignId('cobranca_id')->constrained('cobrancas')->restrictOnDelete();
            $table->string('recibo', 30);
            $table->decimal('valor', 14, 2);
            $table->date('data');
            $table->string('metodo', 20);
            $table->string('referencia', 100)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->unique(['escola_id', 'recibo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagamentos');
        Schema::dropIfExists('cobrancas');
        Schema::dropIfExists('rubricas');
    }
};
