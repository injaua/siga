<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Antigo nome da classe (antes da organização por módulos) → alias polimórfico.
     *
     * @var array<string, string>
     */
    private const ALIASES = [
        'App\\Models\\AnoLectivo' => 'ano_lectivo',
        'App\\Models\\Aula' => 'aula',
        'App\\Models\\ConteudoAula' => 'conteudo_aula',
        'App\\Models\\Disciplina' => 'disciplina',
        'App\\Models\\Material' => 'material',
        'App\\Models\\Turma' => 'turma',
        'App\\Models\\TurmaDisciplina' => 'turma_disciplina',
        'App\\Models\\Matricula' => 'matricula',
        'App\\Models\\Submissao' => 'submissao',
        'App\\Models\\Tarefa' => 'tarefa',
        'App\\Models\\Presenca' => 'presenca',
        'App\\Models\\RegistoAuditoria' => 'registo_auditoria',
        'App\\Models\\Nota' => 'nota',
        'App\\Models\\Perfil' => 'perfil',
        'App\\Models\\Permissao' => 'permissao',
        'App\\Models\\User' => 'user',
        'App\\Models\\Entidade' => 'entidade',
        'App\\Models\\Configuracao' => 'configuracao',
        'App\\Models\\Aluno' => 'aluno',
        'App\\Models\\Encarregado' => 'encarregado',
        'App\\Models\\Professor' => 'professor',
        'App\\Models\\Horario' => 'horario',
        'App\\Models\\TempoLectivo' => 'tempo_lectivo',
    ];

    /**
     * Colunas polimórficas: [tabela, coluna do tipo].
     *
     * @var list<array{0: string, 1: string}>
     */
    private const COLUNAS = [['registos_auditoria', 'alvo_type'], ['personal_access_tokens', 'tokenable_type']];

    /**
     * As relações polimórficas passam a guardar aliases (App\Providers\AppServiceProvider::MAPA_POLIMORFICO)
     * em vez do nome da classe, que mudou com a organização do código por módulos.
     */
    public function up(): void
    {
        $this->converter(self::ALIASES);
    }

    public function down(): void
    {
        $this->converter(array_flip(self::ALIASES));
    }

    /**
     * @param  array<string, string>  $correspondencia
     */
    private function converter(array $correspondencia): void
    {
        foreach (self::COLUNAS as [$tabela, $coluna]) {
            foreach ($correspondencia as $antigo => $novo) {
                DB::table($tabela)->where($coluna, $antigo)->update([$coluna => $novo]);
            }
        }
    }
};
