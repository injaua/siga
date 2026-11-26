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
        Schema::create('alunos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('numero_matricula', 30)->unique();
            $table->date('data_nascimento')->nullable();
            $table->char('sexo', 1)->nullable();
            $table->string('bi', 30)->nullable();
            $table->string('naturalidade')->nullable();
            $table->string('morada')->nullable();
            $table->string('encarregado_nome')->nullable();
            $table->string('encarregado_contacto', 30)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alunos');
    }
};
