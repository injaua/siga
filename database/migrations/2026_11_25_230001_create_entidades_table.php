<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Entidades organizacionais (Ministério, Província, Distrito, ZIP, Rede e Escola) numa
     * única árvore: parent_id liga à estrutura oficial e rede_id à rede que administra a escola.
     */
    public function up(): void
    {
        Schema::create('entidades', function (Blueprint $table) {
            $table->id();
            $table->string('nivel', 20)->index();
            $table->foreignId('parent_id')->nullable()->constrained('entidades')->nullOnDelete();
            $table->foreignId('rede_id')->nullable()->constrained('entidades')->nullOnDelete();
            $table->string('nome');
            $table->string('codigo', 50)->nullable();
            $table->string('estado_vinculo', 20)->nullable();
            // Designações livres da estrutura superior ainda não registada (escola independente).
            $table->string('provincia', 100)->nullable();
            $table->string('distrito', 100)->nullable();
            $table->string('zip', 100)->nullable();
            $table->string('localizacao')->nullable();
            $table->string('contacto', 100)->nullable();
            $table->string('email')->nullable();
            $table->string('tipo_escola', 50)->nullable();
            $table->string('nivel_ensino', 100)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique(['nivel', 'codigo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entidades');
    }
};
