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
        Schema::create('tempos_lectivos', function (Blueprint $table) {
            $table->id();
            $table->string('turno', 20);
            $table->unsignedTinyInteger('numero');
            $table->time('hora_inicio');
            $table->time('hora_fim');
            $table->timestamps();
            $table->unique(['turno', 'numero']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tempos_lectivos');
    }
};
