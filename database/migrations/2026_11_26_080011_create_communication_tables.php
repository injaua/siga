<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Módulo Communication: comunicacoes, destinatarios_comunicacoes.
     */
    public function up(): void
    {
        Schema::create('comunicacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('canal', 20);
            $table->string('assunto')->nullable();
            $table->text('mensagem');
            $table->json('criterios');
            $table->string('estado', 20)->default('pendente');
            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('enviados')->default(0);
            $table->unsignedInteger('falhados')->default(0);
            $table->dateTime('enviado_em')->nullable();
            $table->timestamps();
        });

        Schema::create('destinatarios_comunicacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('comunicacao_id')->constrained('comunicacoes')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('nome');
            $table->string('contacto')->nullable();
            $table->string('estado', 20)->default('pendente');
            $table->string('erro')->nullable();
            $table->dateTime('enviado_em')->nullable();
            $table->dateTime('lido_em')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('destinatarios_comunicacoes');
        Schema::dropIfExists('comunicacoes');
    }
};
