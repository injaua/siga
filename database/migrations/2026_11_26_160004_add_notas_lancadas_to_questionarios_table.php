<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lançamento das notas de um teste online na pauta (tipo, número e trimestre usados).
     */
    public function up(): void
    {
        Schema::table('questionarios', function (Blueprint $table) {
            $table->json('lancamento_pauta')->nullable()->after('publicado');
        });
    }

    public function down(): void
    {
        Schema::table('questionarios', function (Blueprint $table) {
            $table->dropColumn('lancamento_pauta');
        });
    }
};
