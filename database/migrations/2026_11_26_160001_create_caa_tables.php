<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Módulo DistanceLearning: modulos_caa, entregas_modulo_caa, tutorias_caa, avaliacoes_caa.
     */
    public function up(): void
    {
        Schema::create('modulos_caa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->foreignId('disciplina_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('classe');
            $table->unsignedSmallInteger('numero')->default(1);
            $table->string('titulo');
            $table->text('descricao')->nullable();
            $table->foreignId('documento_id')->nullable()->constrained('documentos')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('entregas_modulo_caa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('modulo_id')->constrained('modulos_caa')->cascadeOnDelete();
            $table->foreignId('aluno_id')->constrained()->cascadeOnDelete();
            $table->date('entregue_em');
            $table->timestamps();

            $table->unique(['modulo_id', 'aluno_id']);
        });

        Schema::create('tutorias_caa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->foreignId('disciplina_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('classe')->nullable();
            $table->string('tipo', 20)->default('tutoria');
            $table->string('tema');
            $table->date('data');
            $table->time('hora_inicio')->nullable();
            $table->time('hora_fim')->nullable();
            $table->string('local')->nullable();
            $table->string('tutor')->nullable();
            $table->text('observacoes')->nullable();
            $table->timestamps();
        });

        Schema::create('avaliacoes_caa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->foreignId('modulo_id')->constrained('modulos_caa')->cascadeOnDelete();
            $table->foreignId('aluno_id')->constrained()->cascadeOnDelete();
            $table->date('data');
            $table->decimal('nota', 4, 1)->nullable();
            $table->string('observacoes')->nullable();
            $table->timestamp('resultado_entregue_em')->nullable();
            $table->timestamps();

            $table->unique(['modulo_id', 'aluno_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('avaliacoes_caa');
        Schema::dropIfExists('tutorias_caa');
        Schema::dropIfExists('entregas_modulo_caa');
        Schema::dropIfExists('modulos_caa');
    }
};
