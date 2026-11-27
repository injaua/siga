<?php

namespace App\Modules\Reporting\Services;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Turma;
use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Academic\Services\AmbitoPedagogico;
use App\Modules\Activities\Models\Actividade;
use App\Modules\AI\Models\ConversaIa;
use App\Modules\AI\Services\AlertasAprendizagemService;
use App\Modules\Audit\Models\RegistoAuditoria;
use App\Modules\Cafeteria\Models\Ementa;
use App\Modules\Calendar\Models\Evento;
use App\Modules\Calendar\Models\PeriodoCalendario;
use App\Modules\Communication\Models\Comunicacao;
use App\Modules\Communication\Models\DestinatarioComunicacao;
use App\Modules\Documents\Services\DocumentoService;
use App\Modules\Examinations\Models\Exame;
use App\Modules\Examinations\Models\InscricaoExame;
use App\Modules\Finance\Models\Cobranca;
use App\Modules\Finance\Models\Pagamento;
use App\Modules\Gallery\Services\GaleriaService;
use App\Modules\HumanResources\Models\Ausencia;
use App\Modules\HumanResources\Models\FaltaFuncionario;
use App\Modules\HumanResources\Models\Funcionario;
use App\Modules\HumanResources\Models\ProcessamentoSalarial;
use App\Modules\HumanResources\Models\Vaga;
use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\CatalogoAcessos;
use App\Modules\Inventory\Models\Bem;
use App\Modules\Library\Models\Emprestimo;
use App\Modules\Library\Models\Livro;
use App\Modules\Library\Models\ReservaLivro;
use App\Modules\Movements\Cash\Models\MovimentoCaixa;
use App\Modules\Movements\Cash\Services\TesourariaService;
use App\Modules\Movements\Correspondence\Models\Correspondencia;
use App\Modules\Movements\Gatehouse\Models\RegistoPortaria;
use App\Modules\Movements\Stock\Models\Artigo;
use App\Modules\Movements\Stock\Models\MovimentoStock;
use App\Modules\Schools\Models\Configuracao;
use App\Modules\Schools\Support\ContextoEscola;
use App\Modules\Students\Models\Aluno;
use App\Modules\Tasks\Models\TarefaInterna;
use App\Modules\Transport\Models\InscricaoTransporte;
use App\Modules\Transport\Models\Rota;
use App\Modules\Transport\Models\Viatura;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Painel de cada perfil: o papel do utilizador (perfis, responsabilidades, restrições e módulos a
 * que tem acesso) e os blocos de informação das áreas que pode consultar. Cada bloco só é
 * calculado quando o utilizador tem a permissão correspondente, pelo que dois perfis diferentes
 * vêem painéis diferentes.
 *
 * Um bloco tem: id, titulo, icon, rota (página do frontend) e, opcionalmente, indicadores
 * ([label, valor, formato, tom, dica]), lista ([titulo, itens, vazio]) e barras ([titulo, itens]).
 */
class PainelPorPerfilService
{
    public function __construct(
        private readonly ContextoEscola $contexto,
        private readonly TesourariaService $tesouraria,
        private readonly AlertasAprendizagemService $alertas,
        private readonly DocumentoService $documentos,
        private readonly GaleriaService $galeria,
        private readonly AmbitoPedagogico $ambito,
    ) {}

    /**
     * Perfis do utilizador e módulos a que tem acesso.
     *
     * @return array<string, mixed>
     */
    public function papel(User $user): array
    {
        $permissoes = collect($user->permissoes());
        $modulosPorPermissao = collect(CatalogoAcessos::permissoes())->map(fn (array $permissao) => $permissao['modulo']);

        return [
            'nivel' => $user->nivel()->label(),
            'entidade' => $user->entidade?->nome,
            'perfis' => $user->perfis()->get()->map(fn (Perfil $perfil) => [
                'nome' => $perfil->nome,
                'grupo' => $perfil->grupo,
                'descricao' => $perfil->descricao,
                'restricoes' => $perfil->restricoes,
            ])->values(),
            'modulos' => $permissoes
                ->map(fn (string $chave) => $modulosPorPermissao[$chave] ?? 'personalizadas')
                ->countBy()
                ->map(fn (int $total, string $modulo) => ['modulo' => $modulo, 'nome' => __(CatalogoAcessos::MODULOS[$modulo] ?? $modulo), 'permissoes' => $total])
                ->sortBy('nome')
                ->values(),
            'total_permissoes' => $permissoes->count(),
        ];
    }

    /**
     * Blocos do painel, pela ordem em que são mostrados.
     *
     * @return list<array<string, mixed>>
     */
    public function blocos(User $user, ?Aluno $representado): array
    {
        if (! $this->contexto->definida()) {
            return [];
        }

        $blocos = [
            // Gestão pedagógica: um bloco por âmbito (ciclo, classe, turma ou disciplina).
            ...array_map(fn (array $ambito, int $indice) => fn () => $this->ambitoPedagogico($user, $ambito, $indice), $this->ambito->regras($user)['ambitos'], array_keys($this->ambito->regras($user)['ambitos'])),
            fn () => $this->tarefas($user),
            fn () => $user->temPermissao('financas.ver', 'financas.gerir', 'financas.receber') ? $this->financas() : null,
            fn () => $user->temPermissao('tesouraria.gerir', 'contabilidade.ver', 'contabilidade.gerir') ? $this->tesouraria() : null,
            fn () => $user->temPermissao('funcionarios.ver', 'funcionarios.gerir', 'rh.assiduidade', 'rh.recrutamento', 'rh.salarios') ? $this->recursosHumanos() : null,
            fn () => $user->temPermissao('ia.analisar') ? $this->risco($user) : null,
            fn () => $user->temPermissao('portaria.gerir') ? $this->portaria() : null,
            fn () => $user->temPermissao('correspondencia.gerir', 'correspondencia.despachar') ? $this->expediente($user) : null,
            fn () => $user->temPermissao('stock.gerir') ? $this->stock() : null,
            fn () => $user->temPermissao('inventario.gerir') ? $this->inventario() : null,
            fn () => $user->temPermissao('biblioteca.gerir') ? $this->biblioteca() : null,
            fn () => $user->temPermissao('exames.ver', 'exames.gerir') ? $this->exames($user) : null,
            fn () => $user->professor !== null ? $this->vigilancias($user) : null,
            fn () => $user->temPermissao('transporte.ver', 'transporte.gerir') ? $this->transporte() : null,
            fn () => $user->temPermissao('refeitorio.gerir') ? $this->refeitorio() : null,
            fn () => $user->temPermissao('actividades.gerir') ? $this->actividadesGestao() : null,
            fn () => $user->temPermissao('comunicados.enviar', 'comunicacao.sms', 'comunicacao.whatsapp') ? $this->comunicacao() : null,
            fn () => $user->temPermissao('utilizadores.gerir', 'auditoria.ver') ? $this->acessos($user) : null,
            fn () => $representado !== null ? $this->portalAluno($representado) : null,
            fn () => $user->temPermissao('rh.pedidos') ? $this->meuRh($user) : null,
            fn () => $user->temPermissao('biblioteca.consultar') && ! $user->temPermissao('biblioteca.gerir') ? $this->meusLivros($user) : null,
            fn () => $user->temPermissao('calendario.ver', 'calendario.gerir', 'agenda.ver', 'agenda.gerir') ? $this->agenda($user) : null,
            fn () => $user->temPermissao('refeitorio.ver') && ! $user->temPermissao('refeitorio.gerir') ? $this->ementaDeHoje() : null,
            fn () => $user->temPermissao('actividades.ver') && ! $user->temPermissao('actividades.gerir') ? $this->proximasActividades() : null,
            fn () => $this->mensagensEDocumentos($user),
            fn () => $user->temPermissao('ia.redigir', 'ia.planificar', 'ia.analisar', 'ia.perguntar', 'ia.aprender') ? $this->ia($user) : null,
            fn () => $user->temPermissao('galeria.ver', 'galeria.gerir') ? $this->galeriaRecente($user) : null,
        ];

        return array_values(array_filter(array_map(function (callable $bloco) use ($user, $representado) {
            $dados = $bloco();

            return $dados === null ? null : [...$dados, ...$this->graficos($dados['id'], $user, $representado)];
        }, $blocos)));
    }

    /**
     * Gráficos e tabelas de cada bloco, escolhidos pelo tipo de informação: colunas para valores
     * por mês ou por dia, linhas para comparar entradas e saídas no tempo, barra segmentada para
     * a divisão de um todo, medidores para a ocupação face a um limite e tabelas para listas com
     * várias colunas.
     *
     * @return array<string, mixed>
     */
    private function graficos(string $id, User $user, ?Aluno $representado): array
    {
        $meses = $this->meses();
        $rotulos = array_map(fn (string $mes) => $this->rotuloMes($mes), $meses);
        $desde = $meses[0].'-01';

        return match ($id) {
            'financas' => [
                'grafico' => $this->grafico(__('Recebido nos últimos 6 meses'), $rotulos, [
                    ['nome' => __('Recebido'), 'valores' => $this->somaPorMes(Pagamento::query()->where('data', '>=', $desde)->get(['data', 'valor']), 'data', 'valor')],
                ], 'moeda'),
                'segmentos' => $this->segmentos(__('Cobranças de :mes por estado', ['mes' => $this->rotuloMes(end($meses))]), Cobranca::query()
                    ->where('referencia', end($meses))->where('estado', '!=', 'anulada')->selectRaw('estado, count(*) as total')->groupBy('estado')->pluck('total', 'estado')
                    ->sortKeysUsing(fn ($a, $b) => array_search($a, ['paga', 'parcial', 'pendente']) <=> array_search($b, ['paga', 'parcial', 'pendente']))
                    ->mapWithKeys(fn ($total, $estado) => [__($estado) => (int) $total])->all()),
                'tabela' => $this->tabela(__('Dívida por turma'), [
                    ['chave' => 'turma', 'label' => __('Turma')], ['chave' => 'alunos', 'label' => __('Alunos com dívida'), 'alinhar' => 'end'],
                    ['chave' => 'divida', 'label' => __('Em dívida'), 'formato' => 'moeda', 'alinhar' => 'end'],
                ], Cobranca::query()->whereIn('estado', ['pendente', 'parcial'])->with('aluno.matriculaActual.turma:id,nome')->get()
                    ->groupBy(fn (Cobranca $c) => $c->aluno?->matriculaActual?->turma?->nome ?? __('Sem turma'))
                    ->map(fn (Collection $grupo, string $turma) => ['turma' => $turma, 'alunos' => $grupo->unique('aluno_id')->count(), 'divida' => round($grupo->sum(fn (Cobranca $c) => $c->emDivida()), 2)])
                    ->sortByDesc('divida')->take(6)->values()->all()),
            ],
            'tesouraria' => [
                'grafico' => $this->grafico(__('Entradas e saídas nos últimos 6 meses'), $rotulos, [
                    ['nome' => __('Entradas'), 'valores' => $this->somaPorMes(MovimentoCaixa::query()->where('tipo', 'entrada')->where('data', '>=', $desde)->get(['data', 'valor']), 'data', 'valor')],
                    ['nome' => __('Saídas'), 'valores' => $this->somaPorMes(MovimentoCaixa::query()->where('tipo', 'saida')->where('data', '>=', $desde)->get(['data', 'valor']), 'data', 'valor')],
                ], 'moeda', 'linhas'),
            ],
            'rh' => [
                'grafico' => $this->grafico(__('Dias de falta por mês'), $rotulos, [
                    ['nome' => __('Injustificadas'), 'valores' => $this->somaPorMes(FaltaFuncionario::query()->where('tipo', 'injustificada')->where('data', '>=', $desde)->get(['data', 'dias']), 'data', 'dias')],
                    ['nome' => __('Justificadas'), 'valores' => $this->somaPorMes(FaltaFuncionario::query()->where('tipo', 'justificada')->where('data', '>=', $desde)->get(['data', 'dias']), 'data', 'dias')],
                ]),
                'segmentos' => $this->segmentos(__('Funcionários por vínculo'), Funcionario::query()->where('estado', 'activo')->selectRaw('tipo_vinculo, count(*) as total')
                    ->groupBy('tipo_vinculo')->pluck('total', 'tipo_vinculo')->mapWithKeys(fn ($total, $vinculo) => [__($vinculo) => (int) $total])->all()),
            ],
            'risco' => $user->temPermissao('estatisticas.ver', 'pedagogico.supervisionar') && ! $this->ambito->restrito($user, 'estatisticas.ver', 'pedagogico.supervisionar') ? ['tabela' => $this->aproveitamentoPorTurma()] : [],
            'portaria' => [
                'grafico' => $this->grafico(__('Entradas nos últimos 7 dias'), $this->rotulosDias(), [
                    ['nome' => __('Entradas'), 'valores' => $this->contagemPorDia(RegistoPortaria::query()->where('entrada_em', '>=', today()->subDays(6))->get(['entrada_em']), 'entrada_em')],
                ]),
            ],
            'expediente' => [
                'grafico' => $this->grafico(__('Correspondência por mês'), $rotulos, [
                    ['nome' => __('Recebida'), 'valores' => $this->contagemPorMes(Correspondencia::query()->where('sentido', 'entrada')->where('data', '>=', $desde)->get(['data']), 'data')],
                    ['nome' => __('Expedida'), 'valores' => $this->contagemPorMes(Correspondencia::query()->where('sentido', 'saida')->where('data', '>=', $desde)->get(['data']), 'data')],
                ]),
            ],
            'stock' => [
                'grafico' => $this->grafico(__('Saídas de materiais por mês (movimentos)'), $rotulos, [
                    ['nome' => __('Saídas'), 'valores' => $this->contagemPorMes(MovimentoStock::query()->where('tipo', 'saida')->where('data', '>=', $desde)->get(['data']), 'data')],
                ]),
                'tabela' => $this->tabela(__('Stock actual'), [
                    ['chave' => 'artigo', 'label' => __('Artigo')], ['chave' => 'stock', 'label' => __('Stock'), 'alinhar' => 'end'], ['chave' => 'minimo', 'label' => __('Mínimo'), 'alinhar' => 'end'],
                ], Artigo::query()->orderByRaw('quantidade - stock_minimo')->limit(8)->get()
                    ->map(fn (Artigo $a) => ['artigo' => $a->nome, 'stock' => (float) $a->quantidade.' '.$a->unidade, 'minimo' => (float) $a->stock_minimo, 'alerta' => (float) $a->quantidade <= (float) $a->stock_minimo])->all()),
            ],
            'inventario' => [
                'segmentos' => $this->segmentos(__('Bens por estado'), Bem::query()->selectRaw('estado, count(*) as total')->groupBy('estado')->pluck('total', 'estado')
                    ->mapWithKeys(fn ($total, $estado) => [__($estado) => (int) $total])->all()),
            ],
            'biblioteca' => [
                'grafico' => $this->grafico(__('Empréstimos por mês'), $rotulos, [
                    ['nome' => __('Empréstimos'), 'valores' => $this->contagemPorMes(Emprestimo::query()->where('emprestado_em', '>=', $desde)->get(['emprestado_em']), 'emprestado_em')],
                ]),
                'tabela' => $this->tabela(__('Livros mais procurados'), [
                    ['chave' => 'titulo', 'label' => __('Livro')], ['chave' => 'emprestimos', 'label' => __('Empréstimos'), 'alinhar' => 'end'], ['chave' => 'disponiveis', 'label' => __('Disponíveis'), 'alinhar' => 'end'],
                ], Livro::query()->withCount(['emprestimos', 'emprestimos as em_curso_count' => fn ($q) => $q->whereNull('devolvido_em')])->orderByDesc('emprestimos_count')->limit(5)->get()
                    ->map(fn (Livro $l) => ['titulo' => $l->titulo, 'emprestimos' => $l->emprestimos_count, 'disponiveis' => max(0, $l->exemplares - $l->em_curso_count).'/'.$l->exemplares])->all()),
            ],
            'exames' => [
                'tabela' => $this->tabela(__('Calendário de exames'), [
                    ['chave' => 'data', 'label' => __('Data')], ['chave' => 'disciplina', 'label' => __('Disciplina')], ['chave' => 'sala', 'label' => __('Sala')],
                    ['chave' => 'inscritos', 'label' => __('Inscritos'), 'alinhar' => 'end'],
                ], $this->examesVisiveis($user)->whereDate('data', '>=', today())->where('estado', 'agendado')->with('disciplina:id,nome')->withCount('inscricoes')->orderBy('data')->orderBy('hora_inicio')->limit(8)->get()
                    ->map(fn (Exame $e) => ['data' => $e->data->format('d/m').' '.substr((string) $e->hora_inicio, 0, 5), 'disciplina' => "{$e->disciplina?->nome} ({$e->classe}.ª)", 'sala' => $e->sala ?? '—', 'inscritos' => $e->inscricoes_count])->all()),
            ],
            'transporte' => [
                'medidores' => ['titulo' => __('Ocupação das rotas'), 'itens' => Rota::query()->where('activo', true)->with('viatura:id,lotacao')
                    ->withCount(['inscricoes as activas_count' => fn ($q) => $q->where('estado', 'activa')])->orderBy('nome')->limit(8)->get()
                    ->map(fn (Rota $r) => ['label' => $r->nome, 'valor' => $r->activas_count, 'limite' => $r->viatura?->lotacao])->values()],
            ],
            'refeitorio' => [
                'grafico' => $this->grafico(__('Refeições servidas nos últimos 7 dias'), $this->rotulosDias(), [
                    ['nome' => __('Refeições'), 'valores' => collect($this->dias())->map(fn (string $dia) => (int) Ementa::query()->whereDate('data', $dia)->withCount('servidas')->get()->sum('servidas_count'))->all()],
                ]),
            ],
            'actividades' => $user->temPermissao('actividades.gerir') ? [
                'segmentos' => $this->segmentos(__('Actividades deste ano por estado'), Actividade::query()->whereYear('inicio', today()->year)->selectRaw('estado, count(*) as total')
                    ->groupBy('estado')->pluck('total', 'estado')->mapWithKeys(fn ($total, $estado) => [__($estado) => (int) $total])->all()),
            ] : [],
            'comunicacao' => [
                'grafico' => $this->grafico(__('Comunicações enviadas por mês'), $rotulos, [
                    ['nome' => __('Comunicações'), 'valores' => $this->contagemPorMes(Comunicacao::query()->where('created_at', '>=', $desde)->get(['created_at']), 'created_at')],
                ]),
            ],
            'acessos' => $user->temPermissao('auditoria.ver') ? [
                'tabela' => $this->tabela(__('Actividade recente'), [
                    ['chave' => 'quando', 'label' => __('Quando')], ['chave' => 'quem', 'label' => __('Utilizador')], ['chave' => 'o_que', 'label' => __('Operação')],
                ], RegistoAuditoria::query()->where('entidade_id', $this->contexto->id())->with('user:id,name')->latest('id')->limit(8)->get()
                    ->map(fn (RegistoAuditoria $r) => ['quando' => $r->created_at?->format('d/m H:i'), 'quem' => $r->user?->name ?? '—', 'o_que' => $r->descricao])->all()),
                'lista' => null,
            ] : [],
            'tarefas' => $user->temPermissao('tarefas_internas.gerir') ? [
                'segmentos' => $this->segmentos(__('Tarefas da equipa por estado'), TarefaInterna::query()->selectRaw('estado, count(*) as total')->groupBy('estado')->pluck('total', 'estado')
                    ->sortKeysUsing(fn ($a, $b) => array_search($a, TarefaInterna::ESTADOS) <=> array_search($b, TarefaInterna::ESTADOS))
                    ->mapWithKeys(fn ($total, $estado) => [__($estado) => (int) $total])->all()),
            ] : [],
            'portal' => $representado ? [
                'tabela' => $this->tabela(__('Cobranças em aberto'), [
                    ['chave' => 'descricao', 'label' => __('Descrição')], ['chave' => 'vencimento', 'label' => __('Vencimento')],
                    ['chave' => 'divida', 'label' => __('Em dívida'), 'formato' => 'moeda', 'alinhar' => 'end'],
                ], Cobranca::query()->where('aluno_id', $representado->id)->whereIn('estado', ['pendente', 'parcial'])->orderBy('vencimento')->limit(6)->get()
                    ->map(fn (Cobranca $c) => ['descricao' => $c->descricao, 'vencimento' => $c->vencimento->format('d/m/Y'), 'divida' => $c->emDivida(), 'alerta' => $c->isVencida()])->all()),
            ] : [],
            'meu-rh' => ($funcionario = Funcionario::query()->where('user_id', $user->id)->first()) ? [
                'tabela' => $this->tabela(__('Últimos recibos'), [
                    ['chave' => 'mes', 'label' => __('Mês')], ['chave' => 'bruto', 'label' => __('Bruto'), 'formato' => 'moeda', 'alinhar' => 'end'],
                    ['chave' => 'descontos', 'label' => __('Descontos'), 'formato' => 'moeda', 'alinhar' => 'end'], ['chave' => 'liquido', 'label' => __('Líquido'), 'formato' => 'moeda', 'alinhar' => 'end'],
                ], $funcionario->recibos()->whereHas('processamento', fn ($q) => $q->where('estado', 'fechado'))->with('processamento:id,referencia')->latest('id')->limit(6)->get()
                    ->map(fn ($r) => [
                        'mes' => $r->processamento?->referencia, 'bruto' => (float) $r->salario_base + (float) $r->subsidios,
                        'descontos' => (float) $r->desconto_faltas + (float) $r->inss + (float) $r->irps + (float) $r->outros_descontos, 'liquido' => (float) $r->liquido,
                    ])->all()),
            ] : [],
            default => [],
        };
    }

    /**
     * Aproveitamento de cada turma do ano corrente (positivas e alunos em risco), em cache.
     *
     * @return array<string, mixed>|null
     */
    private function aproveitamentoPorTurma(): ?array
    {
        $trimestre = (int) (Configuracao::valor('trimestre_actual') ?? 1);

        $linhas = Cache::remember('painel.aproveitamento.'.$this->contexto->id().'.'.$trimestre, now()->addMinutes(10), fn () => Turma::query()
            ->whereHas('anoLectivo', fn ($q) => $q->where('activo', true))->orderBy('classe')->orderBy('nome')->get()
            ->map(function (Turma $turma) use ($trimestre) {
                $dados = $this->alertas->turma($turma, $trimestre);
                $disciplinas = collect($dados['disciplinas']);
                $avaliados = $disciplinas->sum('avaliados');

                return [
                    'turma' => $turma->nome,
                    'alunos' => count($dados['alunos']),
                    'positivas' => $avaliados ? round($disciplinas->sum('positivas') / $avaliados * 100).'%' : '—',
                    'alto' => collect($dados['alunos'])->where('risco', 'alto')->count(),
                    'medio' => collect($dados['alunos'])->where('risco', 'medio')->count(),
                ];
            })->all());

        return $this->tabela(__('Aproveitamento por turma (:n.º trimestre)', ['n' => $trimestre]), [
            ['chave' => 'turma', 'label' => __('Turma')], ['chave' => 'alunos', 'label' => __('Alunos'), 'alinhar' => 'end'],
            ['chave' => 'positivas', 'label' => __('Positivas'), 'alinhar' => 'end'], ['chave' => 'alto', 'label' => __('Risco alto'), 'alinhar' => 'end'],
            ['chave' => 'medio', 'label' => __('Risco médio'), 'alinhar' => 'end'],
        ], $linhas);
    }

    /**
     * Últimos meses (YYYY-MM), do mais antigo para o actual.
     *
     * @return list<string>
     */
    private function meses(int $quantidade = 6): array
    {
        return collect(range($quantidade - 1, 0))->map(fn (int $atras) => today()->startOfMonth()->subMonths($atras)->format('Y-m'))->all();
    }

    private function rotuloMes(string $mes): string
    {
        return ucfirst(Carbon::createFromFormat('Y-m-d', "{$mes}-01")->translatedFormat('M y'));
    }

    /**
     * @return list<string>
     */
    private function dias(int $quantidade = 7): array
    {
        return collect(range($quantidade - 1, 0))->map(fn (int $atras) => today()->subDays($atras)->toDateString())->all();
    }

    /**
     * @return list<string>
     */
    private function rotulosDias(): array
    {
        return array_map(fn (string $dia) => ucfirst(Carbon::parse($dia)->translatedFormat('D d')), $this->dias());
    }

    /**
     * @param  Collection<int, Model>  $registos
     * @return list<float>
     */
    private function somaPorMes(Collection $registos, string $data, string $valor): array
    {
        $porMes = $registos->groupBy(fn ($registo) => $registo->{$data}->format('Y-m'))->map(fn (Collection $grupo) => round($grupo->sum(fn ($registo) => (float) $registo->{$valor}), 2));

        return array_map(fn (string $mes) => (float) ($porMes[$mes] ?? 0), $this->meses());
    }

    /**
     * @param  Collection<int, Model>  $registos
     * @return list<int>
     */
    private function contagemPorMes(Collection $registos, string $data): array
    {
        $porMes = $registos->countBy(fn ($registo) => $registo->{$data}->format('Y-m'));

        return array_map(fn (string $mes) => (int) ($porMes[$mes] ?? 0), $this->meses());
    }

    /**
     * @param  Collection<int, Model>  $registos
     * @return list<int>
     */
    private function contagemPorDia(Collection $registos, string $data): array
    {
        $porDia = $registos->countBy(fn ($registo) => $registo->{$data}->toDateString());

        return array_map(fn (string $dia) => (int) ($porDia[$dia] ?? 0), $this->dias());
    }

    /**
     * @param  list<string>  $categorias
     * @param  list<array{nome: string, valores: list<float|int>}>  $series
     * @return array<string, mixed>
     */
    private function grafico(string $titulo, array $categorias, array $series, string $formato = 'numero', string $tipo = 'colunas'): array
    {
        return ['titulo' => $titulo, 'tipo' => $tipo, 'formato' => $formato, 'categorias' => $categorias, 'series' => $series];
    }

    /**
     * Divisão de um todo em partes (no máximo 6; as restantes juntam-se em "Outros").
     *
     * @param  array<string, int|float>  $partes
     * @return array<string, mixed>|null
     */
    private function segmentos(string $titulo, array $partes, string $formato = 'numero'): ?array
    {
        $partes = array_filter($partes, fn ($valor) => $valor > 0);

        if ($partes === []) {
            return null;
        }

        if (count($partes) > 6) {
            arsort($partes);
            $partes = [...array_slice($partes, 0, 5, true), __('Outros') => array_sum(array_slice($partes, 5))];
        }

        return ['titulo' => $titulo, 'formato' => $formato, 'partes' => collect($partes)->map(fn ($valor, $label) => ['label' => (string) $label, 'valor' => $valor])->values()];
    }

    /**
     * @param  list<array{chave: string, label: string, formato?: string, alinhar?: string}>  $colunas
     * @param  list<array<string, mixed>>  $linhas
     * @return array<string, mixed>|null
     */
    private function tabela(string $titulo, array $colunas, array $linhas): ?array
    {
        return $linhas === [] ? null : ['titulo' => $titulo, 'colunas' => $colunas, 'linhas' => $linhas];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function tarefas(User $user): ?array
    {
        if (! $user->temPermissao('tarefas_internas.usar', 'tarefas_internas.gerir')) {
            return null;
        }

        $minhas = TarefaInterna::query()->where('responsavel_id', $user->id)->whereIn('estado', ['pendente', 'em_curso']);
        $equipa = TarefaInterna::query()->whereIn('estado', ['pendente', 'em_curso']);
        $gere = $user->temPermissao('tarefas_internas.gerir');

        return [
            'id' => 'tarefas', 'titulo' => __('As minhas tarefas'), 'icon' => 'check', 'rota' => 'tarefas-equipa',
            'indicadores' => array_values(array_filter([
                $this->indicador(__('Por fazer'), (clone $minhas)->count(), tom: 'brand'),
                $this->indicador(__('Atrasadas'), (clone $minhas)->whereDate('prazo', '<', today())->count(), tom: 'red'),
                $gere ? $this->indicador(__('Abertas na equipa'), (clone $equipa)->count(), tom: 'slate') : null,
                $gere ? $this->indicador(__('Atrasadas na equipa'), (clone $equipa)->whereDate('prazo', '<', today())->count(), tom: 'amber') : null,
            ])),
            'lista' => $this->lista(__('Próximas'), (clone $minhas)->orderByRaw('prazo is null, prazo')->limit(5)->get()
                ->map(fn (TarefaInterna $tarefa) => $this->item($tarefa->titulo, $tarefa->prazo ? __('Prazo: :data', ['data' => $tarefa->prazo->format('d/m/Y')]) : null, __($tarefa->prioridade), $tarefa->prazo?->isPast() ? 'red' : null)),
                __('Sem tarefas pendentes.')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function financas(): array
    {
        $mes = today()->format('Y-m');
        $abertas = Cobranca::query()->whereIn('estado', ['pendente', 'parcial']);
        $vencidas = (clone $abertas)->whereDate('vencimento', '<', today());
        $doMes = Pagamento::query()->whereBetween('data', [today()->startOfMonth()->toDateString(), today()->toDateString()]);

        return [
            'id' => 'financas', 'titulo' => __('Finanças e propinas'), 'icon' => 'chart', 'rota' => 'financas',
            'indicadores' => [
                $this->indicador(__('Recebido este mês'), (float) (clone $doMes)->sum('valor'), 'moeda', 'green'),
                $this->indicador(__('Emitido em :mes', ['mes' => $mes]), (float) Cobranca::query()->where('referencia', $mes)->where('estado', '!=', 'anulada')->sum('valor'), 'moeda'),
                $this->indicador(__('Em dívida'), (float) (clone $abertas)->sum('valor') - (float) (clone $abertas)->sum('valor_pago'), 'moeda', 'amber'),
                $this->indicador(__('Vencido'), (float) (clone $vencidas)->sum('valor') - (float) (clone $vencidas)->sum('valor_pago'), 'moeda', 'red', __(':n cobranças', ['n' => (clone $vencidas)->count()])),
            ],
            'barras' => ['titulo' => __('Recebimentos do mês por método'), 'formato' => 'moeda', 'itens' => (clone $doMes)
                ->selectRaw('metodo, sum(valor) as total')->groupBy('metodo')->pluck('total', 'metodo')
                ->map(fn ($total, $metodo) => ['label' => __($metodo), 'valor' => (float) $total])->values()],
            'lista' => $this->lista(__('Últimos pagamentos'), Pagamento::query()->with('cobranca.aluno.user:id,name')->latest('id')->limit(5)->get()
                ->map(fn (Pagamento $pagamento) => $this->item($pagamento->cobranca?->aluno?->user?->name ?? '—', "{$pagamento->recibo} · {$pagamento->data->format('d/m/Y')}", $this->moeda($pagamento->valor))),
                __('Ainda não há pagamentos.')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function tesouraria(): array
    {
        $doMes = MovimentoCaixa::query()->whereBetween('data', [today()->startOfMonth()->toDateString(), today()->toDateString()]);

        return [
            'id' => 'tesouraria', 'titulo' => __('Tesouraria'), 'icon' => 'grade', 'rota' => 'entradas-saidas', 'query' => ['tab' => 'caixa'],
            'indicadores' => [
                $this->indicador(__('Saldo da caixa'), $this->tesouraria->saldo('caixa'), 'moeda', 'green'),
                $this->indicador(__('Saldo do banco'), $this->tesouraria->saldo('banco'), 'moeda'),
                $this->indicador(__('Entradas do mês'), (float) (clone $doMes)->where('tipo', 'entrada')->sum('valor'), 'moeda', 'green'),
                $this->indicador(__('Saídas do mês'), (float) (clone $doMes)->where('tipo', 'saida')->sum('valor'), 'moeda', 'red'),
            ],
            'barras' => ['titulo' => __('Despesas do mês por categoria'), 'formato' => 'moeda', 'itens' => (clone $doMes)->where('tipo', 'saida')
                ->selectRaw('categoria, sum(valor) as total')->groupBy('categoria')->pluck('total', 'categoria')
                ->map(fn ($total, $categoria) => ['label' => __($categoria), 'valor' => (float) $total])->values()],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function recursosHumanos(): array
    {
        $pendentes = Ausencia::query()->where('estado', 'pedida');
        $ultimo = ProcessamentoSalarial::query()->latest('referencia')->first();

        return [
            'id' => 'rh', 'titulo' => __('Recursos humanos'), 'icon' => 'users', 'rota' => 'rh',
            'indicadores' => [
                $this->indicador(__('Funcionários activos'), Funcionario::query()->where('estado', 'activo')->count()),
                $this->indicador(__('Ausentes hoje'), Ausencia::query()->where('estado', 'aprovada')->whereDate('inicio', '<=', today())->whereDate('fim', '>=', today())->count(), tom: 'amber'),
                $this->indicador(__('Pedidos por decidir'), (clone $pendentes)->count(), tom: 'red'),
                $this->indicador(__('Faltas este mês'), (float) FaltaFuncionario::query()->whereBetween('data', [today()->startOfMonth()->toDateString(), today()->toDateString()])->sum('dias'), tom: 'slate',
                    dica: $ultimo ? __('Salários :ref: :valor (:estado)', ['ref' => $ultimo->referencia, 'valor' => $this->moeda($ultimo->total_liquido), 'estado' => __($ultimo->estado)]) : null),
            ],
            'lista' => $this->lista(__('Pedidos de férias e licenças por decidir'), (clone $pendentes)->with('funcionario:id,nome')->oldest('inicio')->limit(5)->get()
                ->map(fn (Ausencia $ausencia) => $this->item($ausencia->funcionario?->nome ?? '—', __(':tipo · :inicio a :fim', [
                    'tipo' => __($ausencia->tipo), 'inicio' => $ausencia->inicio->format('d/m'), 'fim' => $ausencia->fim->format('d/m'),
                ]), __(':n dias', ['n' => $ausencia->dias])))
                ->when(Vaga::query()->where('estado', 'aberta')->exists(), fn (Collection $itens) => $itens->push($this->item(__('Vagas abertas'), null, (string) Vaga::query()->where('estado', 'aberta')->count(), 'brand'))),
                __('Nenhum pedido por decidir.')),
        ];
    }

    /**
     * Alunos em risco (calculado pelo SIGA): toda a escola para a direcção, ou as turmas do professor.
     *
     * @return array<string, mixed>
     */
    private function risco(User $user): array
    {
        $trimestre = (int) (Configuracao::valor('trimestre_actual') ?? 1);
        $comAmbito = $this->ambito->restrito($user, 'pedagogico.supervisionar', 'pautas.ver');
        $escola = ! $comAmbito && ($user->temPermissao('pedagogico.supervisionar', 'pautas.ver') || $user->professor === null);
        $chave = 'painel.risco.'.$this->contexto->id().'.'.$trimestre.'.'.($escola ? 'escola' : 'utilizador'.$user->id);

        // Com âmbito pedagógico, os alunos das turmas do âmbito; o professor, os das suas turmas.
        $alunos = Cache::remember($chave, now()->addMinutes(10), fn () => $this->alertas->emRisco($trimestre, $escola ? null : Turma::query()
            ->when($comAmbito, fn ($query) => $this->ambito->filtrarTurmas($query, $user, 'pedagogico.supervisionar', 'pautas.ver'),
                fn ($query) => $query->whereHas('turmaDisciplinas', fn ($td) => $td->where('professor_id', $user->professor?->id ?? 0)))
            ->whereHas('anoLectivo', fn ($query) => $query->where('activo', true))->get()));

        $alunos = collect($alunos);

        return [
            'id' => 'risco', 'titulo' => __('Alunos em risco (:n.º trimestre)', ['n' => $trimestre]), 'icon' => 'alert', 'rota' => 'assistente-ia',
            'indicadores' => [
                $this->indicador(__('Risco alto'), $alunos->where('risco', 'alto')->count(), tom: 'red'),
                $this->indicador(__('Risco médio'), $alunos->where('risco', 'medio')->count(), tom: 'amber'),
            ],
            'lista' => $this->lista(__('Prioridades'), $alunos->take(6)->map(fn (array $aluno) => $this->item(
                $aluno['nome'],
                trim("{$aluno['turma']} · ".($aluno['negativas'] ? __('negativas: :lista', ['lista' => implode(', ', $aluno['negativas'])]) : '').' '.__(':n faltas', ['n' => $aluno['faltas']])),
                __($aluno['risco']), $aluno['risco'] === 'alto' ? 'red' : 'amber',
            )), __('Nenhum aluno em risco.')),
        ];
    }

    /**
     * Painel de um âmbito da gestão pedagógica: o ciclo (Director Adjunto Pedagógico e Coordenador
     * de Ciclo), a classe (Coordenador de Classe), a turma (Director de Turma) ou a disciplina no
     * ciclo (Delegado de Disciplina). Turmas, alunos, professores, aproveitamento e alunos em
     * risco no trimestre actual; para o delegado, só a sua disciplina, e as provas marcadas.
     *
     * @param  array<string, mixed>  $ambito
     * @return array<string, mixed>
     */
    private function ambitoPedagogico(User $user, array $ambito, int $indice): array
    {
        $trimestre = (int) (Configuracao::valor('trimestre_actual') ?? 1);
        $anoId = AnoLectivo::corrente()?->id ?? 0;
        $disciplinaId = $ambito['disciplina_id'] ?? null;
        $classes = $ambito['classes'] ?? null;

        $turmas = Turma::query()->where('ano_lectivo_id', $anoId)
            ->when($ambito['tipo'] === 'turma', fn ($q) => $q->whereIn('id', $ambito['turmas'] ?: [0]))
            ->when(in_array($ambito['tipo'], ['ciclo', 'classe'], true), fn ($q) => $q->whereIn('classe', $classes ?: [0]))
            ->when($ambito['tipo'] === 'disciplina', fn ($q) => $q->when($classes !== null, fn ($c) => $c->whereIn('classe', $classes ?: [0]))
                ->whereHas('turmaDisciplinas', fn ($td) => $td->where('disciplina_id', $disciplinaId)))
            ->orderBy('classe')->orderBy('nome')->get();

        $turmaDisciplinas = TurmaDisciplina::query()->whereIn('turma_id', $turmas->modelKeys() ?: [0])
            ->when($disciplinaId, fn ($q) => $q->where('disciplina_id', $disciplinaId));
        $nomeDisciplina = $disciplinaId ? $this->ambito->nomeDisciplina($disciplinaId) : null;

        $porTurma = Cache::remember("painel.ambito.{$this->contexto->id()}.{$user->id}.{$indice}.{$trimestre}", now()->addMinutes(10), fn () => $turmas
            ->map(function (Turma $turma) use ($trimestre, $nomeDisciplina) {
                $dados = $this->alertas->turma($turma, $trimestre);
                $disciplinas = collect($dados['disciplinas'])->when($nomeDisciplina, fn ($d) => $d->where('disciplina', $nomeDisciplina));
                $alunos = collect($dados['alunos']);

                return [
                    'id' => $turma->id,
                    'turma' => $turma->nome,
                    'alunos' => $alunos->count(),
                    'avaliados' => $disciplinas->sum('avaliados'),
                    'positivas' => $disciplinas->sum('positivas'),
                    'disciplinas' => $disciplinas->values()->all(),
                    // Para o delegado, o risco conta só as negativas na sua disciplina.
                    'risco' => $alunos->filter(fn (array $aluno) => $nomeDisciplina ? in_array($nomeDisciplina, $aluno['negativas'], true) : $aluno['risco'] !== null)
                        ->map(fn (array $aluno) => [...$aluno, 'turma' => $turma->nome])->values()->all(),
                ];
            })->values()->all());

        $porTurma = collect($porTurma);
        $avaliados = $porTurma->sum('avaliados');
        $percentagem = $avaliados ? round($porTurma->sum('positivas') / $avaliados * 100, 1) : null;
        $emRisco = $porTurma->flatMap(fn (array $linha) => $linha['risco']);
        $percentagemDe = fn (int $positivas, int $total) => $total ? round($positivas / $total * 100, 1).'%' : '—';

        // O Director de Turma vê a turma disciplina a disciplina; os outros, turma a turma.
        $tabela = $ambito['tipo'] === 'turma'
            ? $this->tabela(__('Aproveitamento por disciplina (:n.º trimestre)', ['n' => $trimestre]), [
                ['chave' => 'disciplina', 'label' => __('Disciplina')], ['chave' => 'media', 'label' => __('Média'), 'alinhar' => 'end'],
                ['chave' => 'positivas', 'label' => __('Positivas'), 'alinhar' => 'end'],
            ], collect($porTurma->first()['disciplinas'] ?? [])->map(fn (array $d) => [
                'disciplina' => $d['disciplina'], 'media' => $d['media'] ?? '—', 'positivas' => $percentagemDe($d['positivas'], $d['avaliados']),
                'alerta' => $d['avaliados'] > 0 && $d['positivas'] / $d['avaliados'] < 0.5,
            ])->all())
            : $this->tabela(__('Aproveitamento por turma (:n.º trimestre)', ['n' => $trimestre]), [
                ['chave' => 'turma', 'label' => __('Turma')], ['chave' => 'alunos', 'label' => __('Alunos'), 'alinhar' => 'end'],
                ['chave' => 'positivas', 'label' => __('Positivas'), 'alinhar' => 'end'], ['chave' => 'risco', 'label' => __('Em risco'), 'alinhar' => 'end'],
            ], $porTurma->map(fn (array $linha) => [
                'turma' => $linha['turma'], 'alunos' => $linha['alunos'], 'positivas' => $percentagemDe($linha['positivas'], $linha['avaliados']),
                'risco' => count($linha['risco']), 'alerta' => $linha['avaliados'] > 0 && $linha['positivas'] / $linha['avaliados'] < 0.5,
            ])->all());

        $indicadores = [
            $ambito['tipo'] === 'turma' ? null : $this->indicador(__('Turmas'), $turmas->count()),
            $this->indicador(__('Alunos'), $porTurma->sum('alunos')),
            $this->indicador(__('Professores'), (clone $turmaDisciplinas)->whereNotNull('professor_id')->distinct()->count('professor_id'), tom: 'slate',
                dica: ($semProfessor = (clone $turmaDisciplinas)->whereNull('professor_id')->count()) ? __(':n disciplina(s) sem professor', ['n' => $semProfessor]) : null),
            $this->indicador(__('Positivas'), $percentagem === null ? '—' : $percentagem.'%', 'texto', $percentagem === null ? 'slate' : ($percentagem >= 50 ? 'green' : 'red'),
                __(':n.º trimestre', ['n' => $trimestre])),
            $this->indicador(__('Alunos em risco'), $emRisco->unique('aluno_id')->count(), tom: 'amber'),
            $ambito['tipo'] === 'disciplina' ? $this->indicador(__('Provas marcadas'), Exame::query()->where('disciplina_id', $disciplinaId)
                ->when($classes !== null, fn ($q) => $q->whereIn('classe', $classes ?: [0]))->whereDate('data', '>=', today())->count(), tom: 'brand') : null,
        ];

        return [
            'id' => 'ambito_'.$indice,
            'titulo' => "{$ambito['funcao']} — {$ambito['titulo']}",
            'icon' => ['ciclo' => 'class', 'classe' => 'class', 'turma' => 'users', 'disciplina' => 'book'][$ambito['tipo']],
            'rota' => $ambito['tipo'] === 'turma' && $turmas->isNotEmpty() ? 'turma' : 'turmas',
            'params' => $ambito['tipo'] === 'turma' && $turmas->isNotEmpty() ? ['id' => $turmas->first()->id] : null,
            'indicadores' => array_values(array_filter($indicadores)),
            'tabela' => $tabela,
            'lista' => $this->lista(__('Alunos em risco'), $emRisco->unique('aluno_id')->take(6)->map(fn (array $aluno) => $this->item(
                $aluno['nome'],
                trim($aluno['turma'].' · '.($aluno['negativas'] ? __('negativas: :lista', ['lista' => implode(', ', $aluno['negativas'])]) : '').' '.__(':n faltas', ['n' => $aluno['faltas']])),
                $aluno['risco'] ? __($aluno['risco']) : null, $aluno['risco'] === 'alto' ? 'red' : 'amber',
            )), __('Nenhum aluno em risco.')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function portaria(): array
    {
        $hoje = RegistoPortaria::query()->whereDate('entrada_em', today());

        return [
            'id' => 'portaria', 'titulo' => __('Portaria'), 'icon' => 'shield', 'rota' => 'entradas-saidas', 'query' => ['tab' => 'portaria'],
            'indicadores' => [
                $this->indicador(__('Na escola agora'), RegistoPortaria::query()->whereNull('saida_em')->count(), tom: 'brand'),
                $this->indicador(__('Entradas hoje'), (clone $hoje)->count()),
                $this->indicador(__('Visitantes hoje'), (clone $hoje)->where('tipo_pessoa', 'visitante')->count(), tom: 'slate'),
                $this->indicador(__('Saídas de alunos hoje'), (clone $hoje)->where('tipo_pessoa', 'aluno')->count(), tom: 'amber'),
            ],
            'lista' => $this->lista(__('Ainda na escola'), RegistoPortaria::query()->whereNull('saida_em')->latest('entrada_em')->limit(6)->get()
                ->map(fn (RegistoPortaria $registo) => $this->item($registo->nome, "{$registo->motivo}".($registo->pessoa_visitada ? " · {$registo->pessoa_visitada}" : ''), $registo->entrada_em->format('H:i'))),
                __('Ninguém por registar a saída.')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function expediente(User $user): array
    {
        $porDespachar = Correspondencia::query()->where('sentido', 'entrada')->whereIn('estado', ['registada', 'em_despacho']);
        $doMes = Correspondencia::query()->whereBetween('data', [today()->startOfMonth()->toDateString(), today()->toDateString()]);

        return [
            'id' => 'expediente', 'titulo' => __('Expediente'), 'icon' => 'file', 'rota' => 'entradas-saidas', 'query' => ['tab' => 'expediente'],
            'indicadores' => [
                $this->indicador(__('Por despachar'), (clone $porDespachar)->count(), tom: 'amber'),
                $this->indicador(__('Urgentes por despachar'), (clone $porDespachar)->where('prioridade', 'urgente')->count(), tom: 'red'),
                $this->indicador(__('Recebidas este mês'), (clone $doMes)->where('sentido', 'entrada')->count()),
                $this->indicador(__('Expedidas este mês'), (clone $doMes)->where('sentido', 'saida')->count(), tom: 'slate'),
            ],
            'lista' => $this->lista(__('Encaminhadas para si'), Correspondencia::query()->where('encaminhado_para_id', $user->id)->whereNotIn('estado', ['respondida', 'arquivada'])->latest('data')->limit(5)->get()
                ->map(fn (Correspondencia $c) => $this->item($c->assunto, "{$c->numero} · {$c->entidade_externa}", $c->prazo?->format('d/m'), $c->prazo?->isPast() ? 'red' : null)),
                __('Nada encaminhado para si.')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function stock(): array
    {
        $abaixo = Artigo::query()->whereColumn('quantidade', '<=', 'stock_minimo');

        return [
            'id' => 'stock', 'titulo' => __('Armazém (stock)'), 'icon' => 'tasks', 'rota' => 'entradas-saidas', 'query' => ['tab' => 'stock'],
            'indicadores' => [
                $this->indicador(__('Artigos'), Artigo::query()->count()),
                $this->indicador(__('No mínimo ou abaixo'), (clone $abaixo)->count(), tom: 'red'),
                $this->indicador(__('Movimentos este mês'), MovimentoStock::query()->whereBetween('data', [today()->startOfMonth()->toDateString(), today()->toDateString()])->count(), tom: 'slate'),
            ],
            'lista' => $this->lista(__('A repor'), (clone $abaixo)->orderBy('nome')->limit(6)->get()
                ->map(fn (Artigo $artigo) => $this->item($artigo->nome, __('Mínimo: :n', ['n' => (float) $artigo->stock_minimo]), (float) $artigo->quantidade.' '.$artigo->unidade, 'red')),
                __('Todos os artigos acima do mínimo.')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function inventario(): array
    {
        $emUso = Bem::query()->where('estado', '!=', 'abatido');

        return [
            'id' => 'inventario', 'titulo' => __('Inventário'), 'icon' => 'class', 'rota' => 'inventario',
            'indicadores' => [
                $this->indicador(__('Bens em uso'), (clone $emUso)->count()),
                $this->indicador(__('Valor de aquisição'), (float) (clone $emUso)->sum('valor_aquisicao'), 'moeda', 'green'),
                $this->indicador(__('Avariados / em reparação'), Bem::query()->whereIn('estado', ['avariado', 'em_reparacao'])->count(), tom: 'red'),
            ],
            'barras' => ['titulo' => __('Bens por categoria'), 'itens' => (clone $emUso)->selectRaw("coalesce(categoria, '—') as categoria, count(*) as total")->groupBy('categoria')
                ->pluck('total', 'categoria')->map(fn ($total, $categoria) => ['label' => $categoria, 'valor' => (int) $total])->values()],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function biblioteca(): array
    {
        $emCurso = Emprestimo::query()->whereNull('devolvido_em');
        $atrasados = (clone $emCurso)->whereDate('devolver_ate', '<', today());

        return [
            'id' => 'biblioteca', 'titulo' => __('Biblioteca'), 'icon' => 'book', 'rota' => 'biblioteca',
            'indicadores' => [
                $this->indicador(__('Exemplares'), (int) Livro::query()->sum('exemplares')),
                $this->indicador(__('Emprestados'), (clone $emCurso)->count(), tom: 'brand'),
                $this->indicador(__('Em atraso'), (clone $atrasados)->count(), tom: 'red'),
                $this->indicador(__('Reservas activas'), ReservaLivro::query()->where('estado', 'activa')->count(), tom: 'amber'),
            ],
            'lista' => $this->lista(__('Devoluções em atraso'), (clone $atrasados)->with(['livro:id,titulo', 'leitor:id,name'])->oldest('devolver_ate')->limit(5)->get()
                ->map(fn (Emprestimo $e) => $this->item($e->livro?->titulo ?? '—', $e->leitor?->name, $e->devolver_ate->format('d/m'), 'red')),
                __('Nenhum livro em atraso.')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function exames(User $user): array
    {
        // Com âmbito pedagógico, só os exames das classes (e disciplina) do âmbito.
        $proximos = $this->examesVisiveis($user)->whereDate('data', '>=', today())->where('estado', 'agendado');

        return [
            'id' => 'exames', 'titulo' => __('Exames'), 'icon' => 'grade', 'rota' => 'exames',
            'indicadores' => [
                $this->indicador(__('Agendados'), (clone $proximos)->count()),
                $this->indicador(__('Nos próximos 7 dias'), (clone $proximos)->whereDate('data', '<=', today()->addDays(7))->count(), tom: 'amber'),
                $this->indicador(__('Notas por lançar'), InscricaoExame::query()->whereNull('nota')->where('presente', true)
                    ->whereHas('exame', fn ($exame) => $this->ambito->filtrarPorClasseEDisciplina($exame, $user, 'exames.ver', 'exames.gerir'))->count(), tom: 'red'),
            ],
            'lista' => $this->lista(__('Próximos exames'), (clone $proximos)->with('disciplina:id,nome')->withCount('inscricoes')->orderBy('data')->orderBy('hora_inicio')->limit(5)->get()
                ->map(fn (Exame $exame) => $this->item("{$exame->disciplina?->nome} ({$exame->classe}.ª)", "{$exame->data->format('d/m')} ".substr((string) $exame->hora_inicio, 0, 5)." · {$exame->sala}", __(':n inscritos', ['n' => $exame->inscricoes_count])))),
        ];
    }

    /**
     * @return Builder<Exame>
     */
    private function examesVisiveis(User $user): Builder
    {
        return Exame::query()->tap(fn (Builder $query) => $this->ambito->filtrarPorClasseEDisciplina($query, $user, 'exames.ver', 'exames.gerir'));
    }

    /**
     * @return array<string, mixed>|null
     */
    private function vigilancias(User $user): ?array
    {
        $exames = Exame::query()->whereHas('vigilantes', fn ($query) => $query->whereKey($user->professor->id))
            ->whereDate('data', '>=', today())->where('estado', 'agendado')->with('disciplina:id,nome')->orderBy('data')->limit(5)->get();

        if ($exames->isEmpty()) {
            return null;
        }

        return [
            'id' => 'vigilancias', 'titulo' => __('As minhas vigilâncias de exame'), 'icon' => 'eye', 'rota' => 'exames',
            'lista' => $this->lista(null, $exames->map(fn (Exame $exame) => $this->item("{$exame->disciplina?->nome} ({$exame->classe}.ª)", $exame->sala, $exame->data->format('d/m').' '.substr((string) $exame->hora_inicio, 0, 5)))),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function transporte(): array
    {
        $lugares = (int) Viatura::query()->where('estado', 'operacional')->sum('lotacao');
        $transportados = InscricaoTransporte::query()->where('estado', 'activa')->count();

        return [
            'id' => 'transporte', 'titulo' => __('Transporte escolar'), 'icon' => 'pin', 'rota' => 'transporte',
            'indicadores' => [
                $this->indicador(__('Rotas activas'), Rota::query()->where('activo', true)->count()),
                $this->indicador(__('Alunos transportados'), $transportados, tom: 'green'),
                $this->indicador(__('Ocupação'), $lugares ? round($transportados / $lugares * 100).'%' : '—', tom: 'slate', dica: __(':n lugares', ['n' => $lugares])),
            ],
            'lista' => $this->lista(__('Seguro ou inspecção a vencer (30 dias)'), Viatura::query()
                ->where(fn ($query) => $query->whereDate('seguro_valido_ate', '<=', today()->addDays(30))->orWhereDate('inspeccao_valida_ate', '<=', today()->addDays(30)))
                ->get()->map(fn (Viatura $viatura) => $this->item($viatura->matricula, __('Seguro: :s · Inspecção: :i', [
                    's' => $viatura->seguro_valido_ate?->format('d/m/Y') ?? '—', 'i' => $viatura->inspeccao_valida_ate?->format('d/m/Y') ?? '—',
                ]), null, 'red')),
                __('Documentação das viaturas em dia.')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function refeitorio(): array
    {
        $hoje = Ementa::query()->whereDate('data', today())->withCount('servidas')->get();

        return [
            'id' => 'refeitorio', 'titulo' => __('Refeitório hoje'), 'icon' => 'home', 'rota' => 'refeitorio',
            'indicadores' => [
                $this->indicador(__('Refeições servidas hoje'), $hoje->sum('servidas_count'), tom: 'green'),
                $this->indicador(__('Servidas este mês'), Ementa::query()->whereBetween('data', [today()->startOfMonth()->toDateString(), today()->toDateString()])->withCount('servidas')->get()->sum('servidas_count')),
            ],
            'lista' => $this->lista(__('Ementa de hoje'), $hoje->map(fn (Ementa $ementa) => $this->item($ementa->prato, __($ementa->refeicao), (string) $ementa->servidas_count)), __('Sem ementa para hoje.')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function actividadesGestao(): array
    {
        return [
            'id' => 'actividades', 'titulo' => __('Actividades escolares'), 'icon' => 'success', 'rota' => 'actividades',
            'indicadores' => [
                $this->indicador(__('Por aprovar'), Actividade::query()->where('estado', 'planeada')->count(), tom: 'amber'),
                $this->indicador(__('Próximas'), Actividade::query()->where('estado', 'aprovada')->where('inicio', '>=', now())->count()),
                $this->indicador(__('Realizadas este ano'), Actividade::query()->where('estado', 'realizada')->whereYear('inicio', today()->year)->count(), tom: 'green'),
                $this->indicador(__('Orçamento aprovado'), (float) Actividade::query()->where('estado', 'aprovada')->sum('orcamento'), 'moeda', 'slate'),
            ],
            'lista' => $this->listaActividades(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function comunicacao(): array
    {
        $doMes = Comunicacao::query()->where('created_at', '>=', today()->startOfMonth());

        return [
            'id' => 'comunicacao', 'titulo' => __('Comunicação'), 'icon' => 'mail', 'rota' => 'comunicacao',
            'indicadores' => [
                $this->indicador(__('Enviadas este mês'), (clone $doMes)->count()),
                $this->indicador(__('Mensagens entregues'), (int) (clone $doMes)->sum('enviados'), tom: 'green'),
                $this->indicador(__('Falhas de entrega'), (int) (clone $doMes)->sum('falhados'), tom: 'red'),
            ],
            'barras' => ['titulo' => __('Por canal (este mês)'), 'itens' => (clone $doMes)->selectRaw('canal, count(*) as total')->groupBy('canal')->pluck('total', 'canal')
                ->map(fn ($total, $canal) => ['label' => __($canal), 'valor' => (int) $total])->values()],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function acessos(User $user): array
    {
        $daEscola = User::query()->where('entidade_id', $this->contexto->id());

        return [
            'id' => 'acessos', 'titulo' => __('Utilizadores e segurança'), 'icon' => 'shield', 'rota' => 'utilizadores',
            'indicadores' => [
                $this->indicador(__('Contas'), (clone $daEscola)->count()),
                $this->indicador(__('Desactivadas'), (clone $daEscola)->where('ativo', false)->count(), tom: 'slate'),
                $this->indicador(__('Sem perfil'), (clone $daEscola)->whereDoesntHave('perfis')->count(), tom: 'amber'),
            ],
            'lista' => $user->temPermissao('auditoria.ver') ? $this->lista(__('Actividade recente'), RegistoAuditoria::query()->where('entidade_id', $this->contexto->id())
                ->with('user:id,name')->latest('id')->limit(5)->get()
                ->map(fn (RegistoAuditoria $registo) => $this->item($registo->descricao, $registo->user?->name, $registo->created_at?->format('d/m H:i')))) : null,
        ];
    }

    /**
     * Situação do aluno (o próprio ou o educando): propinas, exames, transporte e refeitório.
     *
     * @return array<string, mixed>
     */
    private function portalAluno(Aluno $aluno): array
    {
        $abertas = Cobranca::query()->where('aluno_id', $aluno->id)->whereIn('estado', ['pendente', 'parcial']);
        $rota = InscricaoTransporte::query()->where('aluno_id', $aluno->id)->where('estado', 'activa')->with('rota:id,nome,hora_partida')->first();
        $exames = InscricaoExame::query()->where('aluno_id', $aluno->id)->whereHas('exame', fn ($query) => $query->whereDate('data', '>=', today()))
            ->with('exame.disciplina:id,nome')->get()->sortBy('exame.data')->take(5);

        return [
            'id' => 'portal', 'titulo' => __('Propinas, exames e transporte'), 'icon' => 'family', 'rota' => null,
            'indicadores' => [
                $this->indicador(__('Em dívida'), (float) (clone $abertas)->sum('valor') - (float) (clone $abertas)->sum('valor_pago'), 'moeda', 'amber'),
                $this->indicador(__('Cobranças vencidas'), (clone $abertas)->whereDate('vencimento', '<', today())->count(), tom: 'red'),
                $this->indicador(__('Próximos exames'), $exames->count(), tom: 'brand'),
                $this->indicador(__('Transporte'), $rota?->rota?->nome ?? __('Não inscrito'), tom: 'slate', dica: $rota ? __('Paragem: :p · partida :h', ['p' => $rota->paragem ?? '—', 'h' => substr((string) $rota->rota->hora_partida, 0, 5)]) : null),
            ],
            'lista' => $this->lista(__('Exames marcados'), $exames->map(fn (InscricaoExame $inscricao) => $this->item($inscricao->exame->disciplina?->nome ?? '—', $inscricao->exame->sala, $inscricao->exame->data->format('d/m').' '.substr((string) $inscricao->exame->hora_inicio, 0, 5)))->values(), __('Sem exames marcados.')),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function meuRh(User $user): ?array
    {
        $funcionario = Funcionario::query()->where('user_id', $user->id)->first();

        if ($funcionario === null) {
            return null;
        }

        $ferias = $funcionario->ausencias()->where('tipo', 'ferias')->where('estado', 'aprovada')->whereYear('inicio', today()->year)->sum('dias');
        $recibo = $funcionario->recibos()->whereHas('processamento', fn ($query) => $query->where('estado', 'fechado'))->with('processamento:id,referencia')->latest('id')->first();

        return [
            'id' => 'meu-rh', 'titulo' => __('A minha situação laboral'), 'icon' => 'clock', 'rota' => 'meu-rh',
            'indicadores' => [
                $this->indicador(__('Cargo'), $funcionario->cargo, tom: 'slate', dica: __('Desde :data', ['data' => $funcionario->data_admissao->format('d/m/Y')])),
                $this->indicador(__('Dias de férias gozados (:ano)', ['ano' => today()->year]), (int) $ferias),
                $this->indicador(__('Pedidos pendentes'), $funcionario->ausencias()->where('estado', 'pedida')->count(), tom: 'amber'),
                $this->indicador(__('Último salário líquido'), $recibo ? $this->moeda($recibo->liquido) : '—', tom: 'green', dica: $recibo?->processamento?->referencia),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function meusLivros(User $user): array
    {
        $emCurso = Emprestimo::query()->where('user_id', $user->id)->whereNull('devolvido_em')->with('livro:id,titulo')->get();

        return [
            'id' => 'meus-livros', 'titulo' => __('Os meus livros'), 'icon' => 'book', 'rota' => 'biblioteca',
            'lista' => $this->lista(null, $emCurso->map(fn (Emprestimo $e) => $this->item($e->livro?->titulo ?? '—', null, __('até :data', ['data' => $e->devolver_ate->format('d/m')]), $e->devolver_ate->isPast() ? 'red' : null)), __('Sem livros emprestados.')),
        ];
    }

    /**
     * Período do calendário em curso e próximos eventos destinados ao utilizador.
     *
     * @return array<string, mixed>
     */
    private function agenda(User $user): array
    {
        $periodo = PeriodoCalendario::query()->whereDate('inicio', '<=', today())->whereDate('fim', '>=', today())->orderBy('tipo')->first();
        $proximo = PeriodoCalendario::query()->whereDate('inicio', '>', today())->orderBy('inicio')->first();
        $publicos = array_values(array_filter(['todos', $user->temPermissao('portal.aluno') ? 'alunos' : null, $user->temPermissao('portal.encarregado') ? 'encarregados' : null,
            $user->professor !== null ? 'professores' : null, ! $user->isAreaAluno() ? 'funcionarios' : null]));

        return [
            'id' => 'agenda', 'titulo' => __('Calendário e agenda'), 'icon' => 'calendar', 'rota' => 'agenda',
            'indicadores' => array_values(array_filter([
                $periodo ? $this->indicador(__('A decorrer'), $periodo->nome, tom: 'brand', dica: __('até :data', ['data' => $periodo->fim->format('d/m/Y')])) : null,
                $proximo ? $this->indicador(__('A seguir'), $proximo->nome, tom: 'slate', dica: $proximo->inicio->format('d/m/Y')) : null,
            ])),
            'lista' => $this->lista(__('Próximos eventos'), Evento::query()
                ->when(! $user->temPermissao('agenda.gerir'), fn ($query) => $query->whereIn('publico', $publicos))
                ->where('inicio', '>=', now()->startOfDay())->orderBy('inicio')->limit(5)->get()
                ->map(fn (Evento $evento) => $this->item($evento->titulo, $evento->local, $evento->inicio->format('d/m H:i'))),
                __('Sem eventos marcados.')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function ementaDeHoje(): array
    {
        return [
            'id' => 'ementa', 'titulo' => __('Ementa de hoje'), 'icon' => 'home', 'rota' => 'refeitorio',
            'lista' => $this->lista(null, Ementa::query()->whereDate('data', today())->get()
                ->map(fn (Ementa $ementa) => $this->item($ementa->prato, __($ementa->refeicao), $this->moeda($ementa->preco))), __('Sem ementa para hoje.')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function proximasActividades(): array
    {
        return ['id' => 'actividades', 'titulo' => __('Próximas actividades'), 'icon' => 'success', 'rota' => 'actividades', 'lista' => $this->listaActividades()];
    }

    /**
     * @return array<string, mixed>
     */
    private function mensagensEDocumentos(User $user): array
    {
        $porLer = DestinatarioComunicacao::query()->where('user_id', $user->id)->where('estado', 'enviado')->whereNull('lido_em')
            ->whereHas('comunicacao', fn ($query) => $query->where('canal', 'plataforma'));
        $documentos = $user->temPermissao('documentos_partilhados.usar', 'documentos_partilhados.gerir')
            ? $this->documentos->visiveisPara($user)->where('user_id', '!=', $user->id)->latest('id')->limit(4)->get()
            : collect();

        return [
            'id' => 'mensagens', 'titulo' => __('Mensagens e documentos'), 'icon' => 'mail', 'rota' => 'mensagens',
            'indicadores' => [$this->indicador(__('Mensagens por ler'), (clone $porLer)->count(), tom: 'brand')],
            'lista' => $this->lista(__('Recebido recentemente'), (clone $porLer)->with('comunicacao:id,assunto')->latest('id')->limit(3)->get()
                ->map(fn (DestinatarioComunicacao $d) => $this->item($d->comunicacao?->assunto ?? '—', __('Mensagem'), null, 'brand'))
                ->merge($documentos->map(fn ($documento) => $this->item($documento->titulo, __('Documento partilhado'), $documento->created_at?->format('d/m')))),
                __('Nada de novo.')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function ia(User $user): array
    {
        $doMes = ConversaIa::query()->where('user_id', $user->id)->where('created_at', '>=', today()->startOfMonth());

        return [
            'id' => 'ia', 'titulo' => __('Assistente de IA'), 'icon' => 'info', 'rota' => 'assistente-ia',
            'indicadores' => [$this->indicador(__('Conversas este mês'), (clone $doMes)->count(), tom: 'brand')],
            'lista' => $this->lista(__('Recentes'), ConversaIa::query()->where('user_id', $user->id)->latest('updated_at')->limit(3)->get()
                ->map(fn (ConversaIa $conversa) => $this->item($conversa->titulo, __($conversa->tipo), $conversa->updated_at?->format('d/m'))), __('Ainda não usou o assistente.')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function galeriaRecente(User $user): array
    {
        $albuns = $this->galeria->visiveisPara($user)->withCount('fotos')->latest('id')->limit(3)->get();

        return [
            'id' => 'galeria', 'titulo' => __('Galeria'), 'icon' => 'eye', 'rota' => 'galeria',
            'lista' => $this->lista(__('Álbuns recentes'), $albuns->map(fn ($album) => $this->item($album->titulo, $album->data?->format('d/m/Y'), __(':n fotos', ['n' => $album->fotos_count])))->values(), __('Sem álbuns.')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function listaActividades(): array
    {
        return $this->lista(__('A seguir'), Actividade::query()->whereIn('estado', ['planeada', 'aprovada'])->where('inicio', '>=', now()->startOfDay())->orderBy('inicio')->limit(5)->get()
            ->map(fn (Actividade $actividade) => $this->item($actividade->titulo, $actividade->local, $actividade->inicio->format('d/m H:i'), $actividade->estado === 'planeada' ? 'amber' : null)),
            __('Sem actividades marcadas.'));
    }

    /**
     * @return array{label: string, valor: mixed, formato: string, tom: string, dica: string|null}
     */
    private function indicador(string $label, mixed $valor, string $formato = 'numero', string $tom = 'brand', ?string $dica = null): array
    {
        return ['label' => $label, 'valor' => $valor, 'formato' => $formato, 'tom' => $tom, 'dica' => $dica];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $itens
     * @return array{titulo: string|null, itens: Collection<int, array<string, mixed>>, vazio: string|null}
     */
    private function lista(?string $titulo, Collection $itens, ?string $vazio = null): array
    {
        return ['titulo' => $titulo, 'itens' => $itens->values(), 'vazio' => $vazio];
    }

    /**
     * @return array{titulo: string, subtitulo: string|null, valor: string|null, tom: string|null}
     */
    private function item(string $titulo, ?string $subtitulo = null, ?string $valor = null, ?string $tom = null): array
    {
        return ['titulo' => $titulo, 'subtitulo' => $subtitulo, 'valor' => $valor, 'tom' => $tom];
    }

    private function moeda(mixed $valor): string
    {
        return number_format((float) $valor, 2, ',', ' ').' MT';
    }
}
