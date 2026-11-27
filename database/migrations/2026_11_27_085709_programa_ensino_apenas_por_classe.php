<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * O programa de ensino passa a ser só de uma classe: a disciplina escolhe-se no plano
     * analítico (que deixa de a herdar do programa).
     */
    public function up(): void
    {
        DB::table('documentos_planificacao')->where('tipo', 'programa')->update(['disciplina_id' => null]);
    }

    public function down(): void
    {
        // A disciplina dos programas não se recupera.
    }
};
