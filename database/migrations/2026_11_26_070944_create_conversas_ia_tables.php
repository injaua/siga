<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Conversas com o assistente de IA (redacção, planificação, análise, acompanhamento,
     * perguntas) e as respectivas mensagens, com o consumo de tokens.
     */
    public function up(): void
    {
        Schema::create('conversas_ia', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('tipo', 30)->index();
            $table->string('titulo');
            $table->nullableMorphs('referencia');
            $table->timestamps();
        });

        Schema::create('mensagens_ia', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversa_ia_id')->constrained('conversas_ia')->cascadeOnDelete();
            $table->string('papel', 20);
            $table->longText('conteudo');
            $table->string('modelo', 100)->nullable();
            $table->unsignedInteger('tokens_entrada')->default(0);
            $table->unsignedInteger('tokens_saida')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mensagens_ia');
        Schema::dropIfExists('conversas_ia');
    }
};
