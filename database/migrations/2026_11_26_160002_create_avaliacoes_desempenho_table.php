<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Módulo HumanResources: avaliacoes_desempenho.
     */
    public function up(): void
    {
        Schema::create('avaliacoes_desempenho', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->foreignId('professor_id')->nullable()->constrained('professores')->cascadeOnDelete();
            $table->foreignId('funcionario_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('ano');
            $table->unsignedTinyInteger('trimestre')->nullable();
            $table->json('criterios');
            $table->decimal('classificacao', 4, 1);
            $table->string('mencao', 30);
            $table->text('pontos_fortes')->nullable();
            $table->text('a_melhorar')->nullable();
            $table->string('estado', 20)->default('concluida');
            $table->foreignId('avaliador_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('homologado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('homologado_em')->nullable();
            $table->boolean('premiado')->default(false);
            $table->string('premio')->nullable();
            $table->text('comentario_avaliado')->nullable();
            $table->timestamp('visto_em')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('avaliacoes_desempenho');
    }
};
