<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Um encarregado pode ter vários educandos e um aluno vários encarregados.
     */
    public function up(): void
    {
        Schema::create('aluno_encarregado', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aluno_id')->constrained()->cascadeOnDelete();
            $table->foreignId('encarregado_id')->constrained('encarregados')->cascadeOnDelete();
            $table->string('parentesco', 30)->nullable();
            $table->timestamps();
            $table->unique(['aluno_id', 'encarregado_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('aluno_encarregado');
    }
};
