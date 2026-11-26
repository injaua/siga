<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Módulo Movements/Stock: artigos, movimentos_stock.
     */
    public function up(): void
    {
        Schema::create('artigos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->string('codigo', 50)->nullable();
            $table->string('nome');
            $table->string('categoria', 100)->nullable();
            $table->string('unidade', 20)->default('un');
            $table->decimal('stock_minimo', 12, 2)->default(0);
            $table->decimal('quantidade', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['escola_id', 'codigo']);
        });

        Schema::create('movimentos_stock', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->foreignId('artigo_id')->constrained('artigos')->restrictOnDelete();
            $table->string('tipo', 10);
            $table->string('motivo', 20);
            $table->decimal('quantidade', 12, 2);
            $table->decimal('custo_unitario', 14, 2)->nullable();
            $table->date('data');
            $table->string('documento', 100)->nullable();
            $table->string('terceiro')->nullable();
            $table->text('observacoes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimentos_stock');
        Schema::dropIfExists('artigos');
    }
};
