<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Identidade visual de cada nível: a da plataforma (entidade_id nulo), a de cada rede e a de
     * cada escola. Os campos vazios herdam do nível acima (escola → rede → plataforma).
     */
    public function up(): void
    {
        Schema::create('identidades_visuais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entidade_id')->nullable()->unique()->constrained('entidades')->cascadeOnDelete();
            $table->string('nome', 100)->nullable();
            $table->string('sigla', 12)->nullable();
            $table->string('slogan')->nullable();
            $table->string('cor_primaria', 7)->nullable();
            $table->string('cor_secundaria', 7)->nullable();
            $table->string('logo_path')->nullable();
            $table->string('favicon_path')->nullable();
            $table->string('email')->nullable();
            $table->string('telefone', 50)->nullable();
            $table->string('website')->nullable();
            $table->string('rodape')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('identidades_visuais');
    }
};
