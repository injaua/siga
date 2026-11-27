<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Processos individuais: documentos de cada aluno, professor e funcionário da escola,
     * guardados na pasta da pessoa (processos-individuais/<escola>/<tipo>/<nome>).
     */
    public function up(): void
    {
        Schema::create('documentos_processo_individual', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->morphs('pessoa');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('titulo');
            $table->string('categoria', 100)->nullable();
            $table->string('ficheiro_path');
            $table->string('nome_original');
            $table->string('mime', 150)->nullable();
            $table->unsignedBigInteger('tamanho')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('documentos_processo_individual');
    }
};
