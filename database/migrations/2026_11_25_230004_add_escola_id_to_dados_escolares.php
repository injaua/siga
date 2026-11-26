<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabelas com dados operacionais próprios de cada escola (multi-escola). As restantes
     * (turmas-disciplinas, matrículas, aulas, notas, …) pertencem à escola através delas.
     *
     * @var list<string>
     */
    private const TABELAS = ['anos_lectivos', 'alunos', 'professores', 'turmas', 'disciplinas', 'configuracoes', 'tempos_lectivos'];

    /**
     * Índices únicos que passam a ser únicos por escola: [tabela, índice antigo, colunas].
     *
     * @var list<array{0: string, 1: string, 2: list<string>}>
     */
    private const UNICOS = [
        ['anos_lectivos', 'anos_lectivos_ano_unique', ['ano']],
        ['alunos', 'alunos_numero_matricula_unique', ['numero_matricula']],
        ['disciplinas', 'disciplinas_nome_unique', ['nome']],
        ['disciplinas', 'disciplinas_codigo_unique', ['codigo']],
        ['configuracoes', 'configuracoes_chave_unique', ['chave']],
        ['tempos_lectivos', 'tempos_lectivos_turno_numero_unique', ['turno', 'numero']],
    ];

    public function up(): void
    {
        foreach (self::TABELAS as $tabela) {
            Schema::table($tabela, function (Blueprint $table) {
                $table->foreignId('escola_id')->nullable()->after('id')->constrained('entidades')->restrictOnDelete();
            });
        }

        $this->atribuirDadosExistentesAEscola();

        foreach (self::TABELAS as $tabela) {
            Schema::table($tabela, function (Blueprint $table) {
                $table->foreignId('escola_id')->nullable(false)->change();
            });
        }

        foreach (self::UNICOS as [$tabela, $indice, $colunas]) {
            Schema::table($tabela, function (Blueprint $table) use ($indice, $colunas) {
                $table->unique(['escola_id', ...$colunas]);
                $table->dropUnique($indice);
            });
        }
    }

    /**
     * Uma instalação com dados anteriores ao modo multi-escola passa a ter essa escola registada
     * (independente, sem estrutura superior), sem perder nenhum aluno, matrícula ou nota.
     */
    private function atribuirDadosExistentesAEscola(): void
    {
        $temDados = collect(self::TABELAS)->contains(fn (string $tabela) => DB::table($tabela)->exists());

        if (! $temDados) {
            return;
        }

        $config = DB::table('configuracoes')->pluck('valor', 'chave');

        $escolaId = DB::table('entidades')->insertGetId([
            'nivel' => 'escola',
            'nome' => $config['escola_nome'] ?? 'Escola Secundária',
            'codigo' => $config['escola_codigo'] ?? null,
            'estado_vinculo' => 'independent',
            'provincia' => $config['escola_provincia'] ?? null,
            'distrito' => $config['escola_distrito'] ?? null,
            'localizacao' => $config['escola_endereco'] ?? null,
            'contacto' => $config['escola_contacto'] ?? null,
            'activo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach (self::TABELAS as $tabela) {
            DB::table($tabela)->update(['escola_id' => $escolaId]);
        }

        DB::table('users')->update(['entidade_id' => $escolaId]);
    }

    /**
     * Só é possível regressar ao modo de escola única se existir, no máximo, uma escola com dados.
     */
    public function down(): void
    {
        $escolasComDados = collect(self::TABELAS)
            ->flatMap(fn (string $tabela) => DB::table($tabela)->distinct()->pluck('escola_id'))
            ->unique();

        if ($escolasComDados->count() > 1) {
            throw new RuntimeException('Existem dados de várias escolas: não é possível regressar ao modo de escola única.');
        }

        foreach (array_reverse(self::UNICOS) as [$tabela, $indice, $colunas]) {
            Schema::table($tabela, function (Blueprint $table) use ($colunas) {
                $table->unique($colunas);
                $table->dropUnique([...['escola_id'], ...$colunas]);
            });
        }

        foreach (self::TABELAS as $tabela) {
            Schema::table($tabela, function (Blueprint $table) {
                $table->dropConstrainedForeignId('escola_id');
            });
        }
    }
};
