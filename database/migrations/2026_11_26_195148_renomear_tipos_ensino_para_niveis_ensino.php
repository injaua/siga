<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "Tipo de ensino" passa a chamar-se "nível de ensino": tabela tipos_ensino → niveis_ensino,
     * coluna tipo → nivel e, nos ciclos, tipo_ensino_id → nivel_ensino_id. Os dados mantêm-se.
     */
    public function up(): void
    {
        $this->renomear(
            de: ['tabela' => 'tipos_ensino', 'coluna' => 'tipo', 'chave' => 'tipo_ensino_id'],
            para: ['tabela' => 'niveis_ensino', 'coluna' => 'nivel', 'chave' => 'nivel_ensino_id'],
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->renomear(
            de: ['tabela' => 'niveis_ensino', 'coluna' => 'nivel', 'chave' => 'nivel_ensino_id'],
            para: ['tabela' => 'tipos_ensino', 'coluna' => 'tipo', 'chave' => 'tipo_ensino_id'],
        );
    }

    /**
     * Os índices e as chaves estrangeiras são recriados para ficarem com os nomes novos.
     *
     * @param  array{tabela: string, coluna: string, chave: string}  $de
     * @param  array{tabela: string, coluna: string, chave: string}  $para
     */
    private function renomear(array $de, array $para): void
    {
        Schema::table('ciclos_ensino', function (Blueprint $table) use ($de) {
            $table->dropForeign([$de['chave']]);
            $table->dropUnique([$de['chave'], 'ciclo']);
        });

        Schema::table($de['tabela'], function (Blueprint $table) use ($de) {
            $table->dropForeign(['escola_id']);
            $table->dropUnique(['escola_id', $de['coluna']]);
        });

        Schema::rename($de['tabela'], $para['tabela']);

        Schema::table($para['tabela'], function (Blueprint $table) use ($de, $para) {
            $table->renameColumn($de['coluna'], $para['coluna']);
        });

        Schema::table($para['tabela'], function (Blueprint $table) use ($para) {
            $table->foreign('escola_id')->references('id')->on('entidades')->restrictOnDelete();
            $table->unique(['escola_id', $para['coluna']]);
        });

        Schema::table('ciclos_ensino', function (Blueprint $table) use ($de, $para) {
            $table->renameColumn($de['chave'], $para['chave']);
        });

        Schema::table('ciclos_ensino', function (Blueprint $table) use ($para) {
            $table->foreign($para['chave'])->references('id')->on($para['tabela'])->cascadeOnDelete();
            $table->unique([$para['chave'], 'ciclo']);
        });
    }
};
