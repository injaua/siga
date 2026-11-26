<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Módulo Calendar: eventos.
     */
    public function up(): void
    {
        Schema::create('eventos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('escola_id')->constrained('entidades')->restrictOnDelete();
            $table->string('titulo');
            $table->string('tipo', 20)->default('actividade');
            $table->dateTime('inicio');
            $table->dateTime('fim')->nullable();
            $table->string('local')->nullable();
            $table->text('descricao')->nullable();
            $table->string('publico', 20)->default('todos');
            $table->longText('acta')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eventos');
    }
};
