<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Carga horária semanal (número de tempos lectivos) da disciplina na turma.
     */
    public function up(): void
    {
        Schema::table('turma_disciplinas', function (Blueprint $table) {
            $table->unsignedTinyInteger('carga_horaria')->nullable()->after('professor_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('turma_disciplinas', function (Blueprint $table) {
            $table->dropColumn('carga_horaria');
        });
    }
};
