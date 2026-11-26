<?php

use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\Permissao;
use App\Modules\Identity\Support\CatalogoAcessos;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Descrições anteriores dos perfis do sistema: só as que a administração não alterou são
     * substituídas pelas novas funções (órgãos de direcção, conselho pedagógico, turmas).
     *
     * @var array<string, string>
     */
    private const DESCRICOES_ANTERIORES = [
        'director_escola' => 'Dirige a escola: acompanha os indicadores, aprova matrículas, pautas, horários e planos, despacha o expediente e representa a escola.',
        'director_adjunto_pedagogico' => 'Organiza a vida pedagógica: turmas, disciplinas, horários, avaliações, exames, calendário escolar e acompanhamento dos professores.',
        'chefe_secretaria' => 'Coordena a secretaria: alunos, matrículas, transferências, documentos, arquivo, correspondência e a equipa administrativa.',
        'funcionario_secretaria' => 'Atende o público e regista alunos, encarregados, matrículas, documentos e correspondência.',
        'delegado_disciplina' => 'Coordena o grupo de disciplina: planificações, avaliações comuns e reuniões do grupo.',
        'director_classe' => 'Acompanha a turma: aproveitamento, assiduidade e comportamento dos alunos e a ligação com os encarregados.',
        'professor' => 'Lecciona as disciplinas atribuídas: aulas, conteúdos, tarefas, presenças e lançamento de notas, com apoio da IA na planificação.',
        'membro_conselho_pedagogico' => 'Participa nas reuniões do conselho pedagógico e consulta os resultados escolares.',
        'aluno' => 'Acompanha as suas aulas, tarefas, notas, faltas, horário, exames e propinas, com apoio da IA ao estudo.',
        'chefe_turma' => 'Representa a turma junto da direcção de turma e dos professores.',
        'encarregado' => 'Acompanha a vida escolar dos educandos: notas, faltas, tarefas, horário, exames, propinas e comunicações da escola.',
    ];

    /**
     * Permissões já existentes que passam a fazer parte destes perfis (as permissões novas do
     * catálogo são acrescentadas pelo AcessosSeeder).
     *
     * @var array<string, list<string>>
     */
    private const CONCESSOES = [
        'director_escola' => ['reunioes.participar', 'funcionarios.ver'],
        'chefe_secretaria' => ['tesouraria.gerir', 'contabilidade.ver', 'instalacoes.gerir', 'materiais.pedidos', 'refeitorio.gerir', 'cantina.gerir', 'rh.assiduidade', 'reunioes.participar', 'decisoes.registar'],
        'funcionario_secretaria' => ['arquivo.gerir', 'funcionarios.ver', 'rh.assiduidade', 'instalacoes.gerir'],
        'delegado_disciplina' => ['avaliacoes.calendario'],
        'director_classe' => ['actividades.gerir'],
        'membro_conselho_pedagogico' => ['turmas.ver', 'pedagogico.orientar', 'avaliacoes.monitorar', 'documentos_partilhados.usar', 'decisoes.registar'],
        'chefe_turma' => ['reunioes.participar'],
        'encarregado' => ['reunioes.participar', 'biblioteca.consultar'],
    ];

    public function up(): void
    {
        $definicoes = CatalogoAcessos::perfis();

        foreach (self::DESCRICOES_ANTERIORES as $slug => $anterior) {
            $perfil = Perfil::query()->whereNull('entidade_id')->where('slug', $slug)->first();

            if ($perfil === null) {
                continue;
            }

            if ($perfil->descricao === $anterior) {
                $perfil->descricao = $definicoes[$slug]['descricao'];
            }

            // "Director de Classe" passa a chamar-se Director de Turma.
            if ($slug === 'director_classe' && $perfil->nome === 'Director de Classe') {
                $perfil->nome = 'Director de Turma';
            }

            if (blank($perfil->restricoes) && isset($definicoes[$slug]['restricoes'])) {
                $perfil->restricoes = $definicoes[$slug]['restricoes'];
            }

            $perfil->save();
            $perfil->permissoes()->syncWithoutDetaching(Permissao::query()->whereIn('chave', self::CONCESSOES[$slug] ?? [])->pluck('id'));
        }
    }

    public function down(): void
    {
        // As descrições e as concessões ficam: a administração pode ajustá-las nos perfis.
    }
};
