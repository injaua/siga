<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Módulo Documents: documentos.
     */
    public function up(): void
    {
        Schema::create('documentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('titulo');
            $table->text('descricao')->nullable();
            $table->string('categoria', 100)->nullable();
            $table->string('ficheiro_path');
            $table->string('nome_original');
            $table->string('mime', 150)->nullable();
            $table->unsignedBigInteger('tamanho')->default(0);
            $table->string('visibilidade', 20)->default('privado');
            $table->timestamps();
        });

        Schema::create('documento_partilhas', function (Blueprint $table) {
            $table->foreignId('documento_id')->constrained('documentos')->cascadeOnDelete();
            $table->foreignId('perfil_id')->constrained('perfis')->cascadeOnDelete();
            $table->primary(['documento_id', 'perfil_id']);
        });

        Schema::create('documento_utilizadores', function (Blueprint $table) {
            $table->foreignId('documento_id')->constrained('documentos')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['documento_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documento_utilizadores');
        Schema::dropIfExists('documento_partilhas');
        Schema::dropIfExists('documentos');
    }
};
