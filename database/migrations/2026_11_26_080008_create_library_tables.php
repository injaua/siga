<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Módulo Library: livros, emprestimos, reservas_livros.
     */
    public function up(): void
    {
        Schema::create('livros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->string('titulo');
            $table->string('autor')->nullable();
            $table->string('isbn', 20)->nullable();
            $table->string('editora')->nullable();
            $table->unsignedSmallInteger('ano')->nullable();
            $table->string('categoria', 100)->nullable();
            $table->unsignedSmallInteger('exemplares')->default(1);
            $table->string('localizacao', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('emprestimos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->foreignId('livro_id')->constrained('livros')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('emprestado_em');
            $table->date('devolver_ate');
            $table->date('devolvido_em')->nullable();
            $table->string('observacoes')->nullable();
            $table->foreignId('registado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('reservas_livros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->foreignId('livro_id')->constrained('livros')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('estado', 20)->default('activa');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservas_livros');
        Schema::dropIfExists('emprestimos');
        Schema::dropIfExists('livros');
    }
};
