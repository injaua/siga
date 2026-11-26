<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Módulo Inventory: bens, ocorrencias_bens.
     */
    public function up(): void
    {
        Schema::create('bens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->string('codigo', 50)->nullable();
            $table->string('nome');
            $table->string('categoria', 100)->nullable();
            $table->string('localizacao')->nullable();
            $table->string('estado', 20)->default('bom');
            $table->date('data_aquisicao')->nullable();
            $table->decimal('valor_aquisicao', 14, 2)->nullable();
            $table->string('fornecedor')->nullable();
            $table->string('numero_serie', 100)->nullable();
            $table->string('responsavel')->nullable();
            $table->text('observacoes')->nullable();
            $table->timestamps();

            $table->unique(['escola_id', 'codigo']);
        });

        Schema::create('ocorrencias_bens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bem_id')->constrained('bens')->cascadeOnDelete();
            $table->string('tipo', 20);
            $table->date('data');
            $table->text('descricao');
            $table->decimal('custo', 14, 2)->nullable();
            $table->string('localizacao_nova')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ocorrencias_bens');
        Schema::dropIfExists('bens');
    }
};
