<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * As permissões do catálogo do sistema (sistema = true) passam a conviver com permissões
     * criadas pela administração da plataforma, com uma descrição opcional.
     */
    public function up(): void
    {
        Schema::table('permissoes', function (Blueprint $table) {
            $table->text('descricao')->nullable()->after('nome');
            $table->boolean('sistema')->default(true)->after('niveis');
        });
    }

    public function down(): void
    {
        Schema::table('permissoes', function (Blueprint $table) {
            $table->dropColumn(['descricao', 'sistema']);
        });
    }
};
