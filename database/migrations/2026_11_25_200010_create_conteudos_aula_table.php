<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('conteudos_aula', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aula_id')->constrained()->cascadeOnDelete();
            $table->string('tipo', 10);
            $table->string('titulo')->nullable();
            $table->text('conteudo');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('conteudos_aula');
    }
};
