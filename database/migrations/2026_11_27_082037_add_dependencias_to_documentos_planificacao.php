<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Dependências da planificação: o programa de ensino é de uma classe e disciplina; o plano
     * analítico depende de um programa e é de um ano lectivo e trimestre; o plano quinzenal
     * depende de um plano analítico e cobre um período (até duas semanas); o plano de aula
     * depende de um plano quinzenal. A classe, a disciplina, o ano e o trimestre herdam-se do
     * documento de que dependem (guardados também em cada um, para filtrar).
     */
    public function up(): void
    {
        Schema::table('documentos_planificacao', function (Blueprint $table) {
            $table->foreignId('documento_pai_id')->nullable()->after('pasta_id')->constrained('documentos_planificacao')->restrictOnDelete();
            $table->unsignedTinyInteger('classe')->nullable()->after('documento_pai_id');
            $table->foreignId('disciplina_id')->nullable()->after('classe')->constrained('disciplinas')->restrictOnDelete();
            $table->foreignId('ano_lectivo_id')->nullable()->after('disciplina_id')->constrained('anos_lectivos')->restrictOnDelete();
            $table->unsignedTinyInteger('trimestre')->nullable()->after('ano_lectivo_id');
            $table->date('data_inicio')->nullable()->after('trimestre');
            $table->date('data_fim')->nullable()->after('data_inicio');

            $table->index(['escola_id', 'tipo', 'classe', 'disciplina_id'], 'documentos_planificacao_ambito_index');
        });

        Schema::table('planificacoes', function (Blueprint $table) {
            $table->foreignId('documento_quinzenal_id')->nullable()->after('plano_pai_id')->constrained('documentos_planificacao')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('planificacoes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('documento_quinzenal_id');
        });

        Schema::table('documentos_planificacao', function (Blueprint $table) {
            $table->dropIndex('documentos_planificacao_ambito_index');
            $table->dropConstrainedForeignId('documento_pai_id');
            $table->dropConstrainedForeignId('disciplina_id');
            $table->dropConstrainedForeignId('ano_lectivo_id');
            $table->dropColumn(['classe', 'trimestre', 'data_inicio', 'data_fim']);
        });
    }
};
