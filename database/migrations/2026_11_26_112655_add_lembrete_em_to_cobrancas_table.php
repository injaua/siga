<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Data do último lembrete de dívida enviado (evita repetir o lembrete todos os dias).
     */
    public function up(): void
    {
        Schema::table('cobrancas', function (Blueprint $table) {
            $table->timestamp('lembrete_em')->nullable()->after('estado');
        });
    }

    public function down(): void
    {
        Schema::table('cobrancas', function (Blueprint $table) {
            $table->dropColumn('lembrete_em');
        });
    }
};
