<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * O Director de Turma tem como âmbito uma turma.
     */
    public function up(): void
    {
        Schema::table('funcoes_pedagogicas', function (Blueprint $table) {
            $table->foreignId('turma_id')->nullable()->after('disciplina_id')->constrained('turmas')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('funcoes_pedagogicas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('turma_id');
        });
    }
};
