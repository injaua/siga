<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Módulo Movements/Cash: movimentos_caixa.
     */
    public function up(): void
    {
        Schema::create('movimentos_caixa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->string('tipo', 10);
            $table->string('categoria', 30);
            $table->string('descricao');
            $table->decimal('valor', 14, 2);
            $table->date('data');
            $table->string('metodo', 20)->default('numerario');
            $table->string('conta', 10)->default('caixa');
            $table->string('documento', 100)->nullable();
            $table->nullableMorphs('origem');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimentos_caixa');
    }
};
