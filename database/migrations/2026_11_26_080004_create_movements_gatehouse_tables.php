<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Módulo Movements/Gatehouse: registos_portaria.
     */
    public function up(): void
    {
        Schema::create('registos_portaria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->string('tipo_pessoa', 20);
            $table->string('nome');
            $table->string('documento', 60)->nullable();
            $table->foreignId('aluno_id')->nullable()->constrained()->nullOnDelete();
            $table->string('motivo');
            $table->string('pessoa_visitada')->nullable();
            $table->dateTime('entrada_em');
            $table->dateTime('saida_em')->nullable();
            $table->string('viatura', 30)->nullable();
            $table->string('autorizado_por')->nullable();
            $table->text('observacoes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registos_portaria');
    }
};
