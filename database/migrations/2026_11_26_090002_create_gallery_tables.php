<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Módulo Gallery: albuns, fotos.
     */
    public function up(): void
    {
        Schema::create('albuns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->string('titulo');
            $table->text('descricao')->nullable();
            $table->date('data')->nullable();
            $table->string('publico', 20)->default('todos');
            $table->boolean('publicado')->default(false);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('fotos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('album_id')->constrained('albuns')->cascadeOnDelete();
            $table->string('caminho');
            $table->string('legenda')->nullable();
            $table->unsignedInteger('ordem')->default(0);
            $table->unsignedBigInteger('tamanho')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fotos');
        Schema::dropIfExists('albuns');
    }
};
