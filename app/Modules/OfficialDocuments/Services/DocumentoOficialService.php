<?php

namespace App\Modules\OfficialDocuments\Services;

use App\Modules\Academic\Services\EstruturaEnsinoService;
use App\Modules\Admissions\Models\Matricula;
use App\Modules\Audit\Services\AuditoriaService;
use App\Modules\Branding\Services\IdentidadeVisualService;
use App\Modules\Communication\Services\NotificacaoService;
use App\Modules\Grades\Services\AvaliacaoService;
use App\Modules\Identity\Models\User;
use App\Modules\OfficialDocuments\Models\DocumentoOficial;
use App\Modules\OfficialDocuments\Models\ModeloDocumento;
use App\Modules\OfficialDocuments\Models\PedidoDocumento;
use App\Modules\Schools\Models\Configuracao;
use App\Modules\Schools\Support\ContextoEscola;
use App\Modules\Students\Models\Aluno;
use App\Shared\Support\CodigoQr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Documentos oficiais da escola (declarações, certificados, boletins e guias de transferência):
 * emissão a partir de modelos editáveis, numeração anual, aprovação, anulação, impressão com
 * código QR e verificação pública da autenticidade.
 *
 * O conteúdo é congelado no momento da emissão: alterações posteriores às notas ou ao modelo não
 * mudam um documento já emitido.
 */
class DocumentoOficialService
{
    /**
     * Modelos por omissão (a escola pode substituí-los). Marcadores entre chavetas; {tabela_notas}
     * insere as classificações finais e {tabela_trimestral} as médias de cada trimestre.
     *
     * @var array<string, array{titulo: string, corpo: string}>
     */
    public const MODELOS_PADRAO = [
        'declaracao_matricula' => [
            'titulo' => 'DECLARAÇÃO DE MATRÍCULA',
            'corpo' => "Para os devidos efeitos, declara-se que {aluno.nome}, nascido(a) a {aluno.data_nascimento}, natural de {aluno.naturalidade}, portador(a) do B.I. n.º {aluno.bi}, educando(a) de {encarregado.nome}, se encontra matriculado(a) nesta escola na {turma.classe}.ª classe, turma {turma.nome}, turno {turma.turno}, no ano lectivo de {ano_lectivo}, com o processo n.º {aluno.numero_matricula}.\n\nA presente declaração destina-se a {finalidade}.\n\nPor ser verdade e me ter sido solicitada, passa-se a presente declaração, que vai assinada e autenticada.",
        ],
        'declaracao_frequencia' => [
            'titulo' => 'DECLARAÇÃO DE FREQUÊNCIA',
            'corpo' => "Para os devidos efeitos, declara-se que {aluno.nome}, com o processo n.º {aluno.numero_matricula}, frequenta nesta escola a {turma.classe}.ª classe, turma {turma.nome}, turno {turma.turno}, no ano lectivo de {ano_lectivo}, registando até à presente data {faltas} falta(s).\n\nA presente declaração destina-se a {finalidade}.\n\nPor ser verdade e me ter sido solicitada, passa-se a presente declaração, que vai assinada e autenticada.",
        ],
        'declaracao_aproveitamento' => [
            'titulo' => 'DECLARAÇÃO DE APROVEITAMENTO',
            'corpo' => "Para os devidos efeitos, declara-se que {aluno.nome}, com o processo n.º {aluno.numero_matricula}, frequentou no ano lectivo de {ano_lectivo} a {turma.classe}.ª classe, turma {turma.nome}, tendo obtido as seguintes classificações:\n\n{tabela_notas}\n\nMédia global: {media_global} valores. Situação: {situacao}.\n\nA presente declaração destina-se a {finalidade}.",
        ],
        'certificado' => [
            'titulo' => 'CERTIFICADO DE HABILITAÇÕES',
            'corpo' => "Certifica-se que {aluno.nome}, nascido(a) a {aluno.data_nascimento}, natural de {aluno.naturalidade}, portador(a) do B.I. n.º {aluno.bi}, concluiu nesta escola a {turma.classe}.ª classe no ano lectivo de {ano_lectivo}, com as seguintes classificações finais:\n\n{tabela_notas}\n\nMédia final: {media_global} valores.\n\nPor ser verdade, passa-se o presente certificado, que vai assinado e autenticado.",
        ],
        'boletim' => [
            'titulo' => 'BOLETIM DE NOTAS',
            'corpo' => "Aluno(a): {aluno.nome} · Processo n.º {aluno.numero_matricula}\n{turma.classe}.ª classe, turma {turma.nome} · Ano lectivo {ano_lectivo}\n\n{tabela_trimestral}\n\nMédia global: {media_global} · Situação: {situacao}",
        ],
        'guia_transferencia' => [
            'titulo' => 'GUIA DE TRANSFERÊNCIA',
            'corpo' => "Comunica-se que {aluno.nome}, com o processo n.º {aluno.numero_matricula}, matriculado(a) nesta escola na {turma.classe}.ª classe, turma {turma.nome}, no ano lectivo de {ano_lectivo}, foi transferido(a), a pedido do encarregado de educação, para a escola {escola_destino}.\n\nSeguem as classificações obtidas até à presente data:\n\n{tabela_trimestral}",
        ],
    ];

    /**
     * Marcadores disponíveis nos modelos (para ajuda na edição).
     *
     * @var list<string>
     */
    public const MARCADORES = [
        '{aluno.nome}', '{aluno.numero_matricula}', '{aluno.data_nascimento}', '{aluno.naturalidade}', '{aluno.bi}', '{aluno.morada}',
        '{encarregado.nome}', '{turma.nome}', '{turma.classe}', '{turma.ciclo}', '{turma.nivel_ensino}', '{turma.turno}', '{ano_lectivo}', '{escola.nome}', '{escola.distrito}',
        '{escola.provincia}', '{director}', '{data}', '{finalidade}', '{escola_destino}', '{faltas}', '{media_global}', '{situacao}',
        '{tabela_notas}', '{tabela_trimestral}',
    ];

    public function __construct(
        private readonly AvaliacaoService $avaliacoes,
        private readonly AuditoriaService $auditoria,
        private readonly ContextoEscola $contexto,
        private readonly IdentidadeVisualService $identidade,
        private readonly NotificacaoService $notificacoes,
        private readonly EstruturaEnsinoService $ensino,
    ) {}

    /**
     * O modelo em uso para o tipo: o da escola, ou o modelo por omissão (por guardar).
     */
    public function modelo(string $tipo): ModeloDocumento
    {
        $padrao = self::MODELOS_PADRAO[$tipo] ?? throw ValidationException::withMessages(['tipo' => __('Tipo de documento desconhecido.')]);

        return ModeloDocumento::query()->where('tipo', $tipo)->where('activo', true)->first()
            ?? new ModeloDocumento(['tipo' => $tipo, 'titulo' => $padrao['titulo'], 'corpo' => $padrao['corpo'], 'activo' => true]);
    }

    /**
     * Emite o documento. Quem tem a permissão de aprovar emite-o já aprovado; caso contrário fica
     * a aguardar a aprovação do Chefe da Secretaria ou da Direcção.
     *
     * @param  array{finalidade?: string|null, escola_destino?: string|null}  $dados
     *
     * @throws ValidationException
     */
    public function emitir(Aluno $aluno, string $tipo, array $dados, User $emissor, ?PedidoDocumento $pedido = null): DocumentoOficial
    {
        $matricula = $aluno->matriculaActual ?? Matricula::query()->where('aluno_id', $aluno->id)->with('turma.anoLectivo')->latest('id')->first();

        if ($matricula === null) {
            throw ValidationException::withMessages(['aluno_id' => __('O aluno não tem matrícula registada.')]);
        }

        if ($tipo === 'guia_transferencia' && blank($dados['escola_destino'] ?? null)) {
            throw ValidationException::withMessages(['escola_destino' => __('Indique a escola de destino.')]);
        }

        $modelo = $this->modelo($tipo);
        $conteudo = $this->emPortugues(fn () => $this->renderizar($modelo, $aluno, $matricula, $dados));
        $aprovado = $emissor->temPermissao('documentos.aprovar');

        $documento = DB::transaction(function () use ($aluno, $tipo, $dados, $emissor, $pedido, $matricula, $modelo, $conteudo, $aprovado) {
            $documento = DocumentoOficial::query()->create([
                'numero' => $this->proximoNumero(),
                'tipo' => $tipo,
                'titulo' => $modelo->titulo,
                'aluno_id' => $aluno->id,
                'matricula_id' => $matricula->id,
                'pedido_id' => $pedido?->id,
                'conteudo' => $conteudo,
                'dados' => array_filter($dados, fn ($valor) => filled($valor)),
                'codigo' => $this->novoCodigo(),
                'estado' => $aprovado ? 'emitido' : 'por_aprovar',
                'emitido_por' => $emissor->id,
                'aprovado_por' => $aprovado ? $emissor->id : null,
                'aprovado_em' => $aprovado ? now() : null,
            ]);

            $pedido?->update(['estado' => $aprovado ? 'pronto' : 'em_tratamento', 'documento_oficial_id' => $documento->id, 'tratado_por' => $emissor->id]);

            if ($pedido && $aprovado) {
                $this->avisarPedidoPronto($documento);
            }

            return $documento;
        });

        $this->auditoria->registar('documento_oficial.emitido', __(':titulo n.º :numero emitido para :aluno', [
            'titulo' => $documento->titulo, 'numero' => $documento->numero, 'aluno' => $aluno->user?->name,
        ]), $documento);

        return $documento;
    }

    /**
     * @throws ValidationException
     */
    public function aprovar(DocumentoOficial $documento, User $aprovador): DocumentoOficial
    {
        if ($documento->estado !== 'por_aprovar') {
            throw ValidationException::withMessages(['estado' => __('O documento não está a aguardar aprovação.')]);
        }

        DB::transaction(function () use ($documento, $aprovador) {
            $documento->update(['estado' => 'emitido', 'aprovado_por' => $aprovador->id, 'aprovado_em' => now()]);
            if ($documento->pedido) {
                $documento->pedido->update(['estado' => 'pronto']);
                $this->avisarPedidoPronto($documento);
            }
        });

        $this->auditoria->registar('documento_oficial.aprovado', __(':titulo n.º :numero aprovado', ['titulo' => $documento->titulo, 'numero' => $documento->numero]), $documento);

        return $documento;
    }

    /**
     * @throws ValidationException
     */
    public function anular(DocumentoOficial $documento, string $motivo): DocumentoOficial
    {
        if ($documento->estado === 'anulado') {
            throw ValidationException::withMessages(['estado' => __('O documento já está anulado.')]);
        }

        $documento->update(['estado' => 'anulado', 'anulado_em' => now(), 'motivo_anulacao' => $motivo]);

        $this->auditoria->registar('documento_oficial.anulado', __(':titulo n.º :numero anulado: :motivo', [
            'titulo' => $documento->titulo, 'numero' => $documento->numero, 'motivo' => $motivo,
        ]), $documento);

        return $documento;
    }

    /**
     * Página pronta a imprimir (ou guardar como PDF), com o código QR de verificação.
     */
    public function html(DocumentoOficial $documento): string
    {
        $escola = $documento->escola_id === $this->contexto->id() ? $this->contexto->escola() : null;
        $url = $this->urlVerificacao($documento->codigo);

        return $this->emPortugues(fn () => view('documentos.oficial', [
            'documento' => $documento->loadMissing(['aprovador:id,name', 'aluno.user:id,name']),
            'escola' => $escola,
            'identidade' => $this->identidade->efectiva($escola),
            'director' => Configuracao::valor('escola_director'),
            'urlVerificacao' => $url,
            'qr' => CodigoQr::svg($url),
        ])->render());
    }

    public function urlVerificacao(string $codigo): string
    {
        return url('/verificar/'.$codigo);
    }

    /**
     * Dados públicos de um documento a partir do código (sem dados pessoais além do nome).
     *
     * @return array<string, mixed>|null
     */
    public function verificar(string $codigo): ?array
    {
        $documento = DocumentoOficial::query()->withoutGlobalScopes()->where('codigo', strtoupper($codigo))
            ->with(['aluno' => fn ($query) => $query->withoutGlobalScopes()->with('user:id,name'), 'escola:id,nome'])->first();

        if ($documento === null) {
            return null;
        }

        return [
            'valido' => $documento->estado === 'emitido',
            'estado' => $documento->estado,
            'titulo' => $documento->titulo,
            'numero' => $documento->numero,
            'aluno' => $documento->aluno?->user?->name,
            'escola' => $documento->escola?->nome,
            'emitido_em' => ($documento->aprovado_em ?? $documento->created_at)?->toDateString(),
            'anulado_em' => $documento->anulado_em?->toDateString(),
        ];
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    private function renderizar(ModeloDocumento $modelo, Aluno $aluno, Matricula $matricula, array $dados): string
    {
        $aluno->loadMissing(['user:id,name', 'encarregados.user:id,name']);
        $matricula->loadMissing('turma.anoLectivo');
        $escola = $this->contexto->escola();
        $precisaNotas = Str::contains($modelo->corpo, ['{tabela_notas}', '{tabela_trimestral}', '{media_global}', '{situacao}']);
        $boletim = $precisaNotas ? $this->avaliacoes->boletim($aluno, $matricula) : null;
        $ensino = $this->ensino->descrever($matricula->turma?->classe);

        $valores = [
            '{aluno.nome}' => $aluno->user?->name,
            '{aluno.numero_matricula}' => $aluno->numero_matricula,
            '{aluno.data_nascimento}' => $aluno->data_nascimento?->format('d/m/Y'),
            '{aluno.naturalidade}' => $aluno->naturalidade,
            '{aluno.bi}' => $aluno->bi,
            '{aluno.morada}' => $aluno->morada,
            '{encarregado.nome}' => $aluno->encarregados->first()?->user?->name ?? $aluno->encarregado_nome,
            '{turma.nome}' => $matricula->turma?->nome,
            '{turma.classe}' => $matricula->turma?->classe,
            '{turma.ciclo}' => $ensino['ciclo_label'] ?? null,
            '{turma.nivel_ensino}' => $ensino['nivel_label'] ?? null,
            '{turma.turno}' => $matricula->turma?->turno,
            '{ano_lectivo}' => $matricula->turma?->anoLectivo?->ano,
            '{escola.nome}' => $escola?->nome,
            '{escola.distrito}' => $escola?->distrito,
            '{escola.provincia}' => $escola?->provincia,
            '{director}' => Configuracao::valor('escola_director'),
            '{data}' => $this->dataPorExtenso(today()),
            '{finalidade}' => $dados['finalidade'] ?? __('fins convenientes'),
            '{escola_destino}' => $dados['escola_destino'] ?? null,
            '{faltas}' => Str::contains($modelo->corpo, '{faltas}') ? $this->faltas($aluno, $matricula) : null,
            '{media_global}' => $boletim['media_global_arredondada'] ?? '—',
            '{situacao}' => $boletim['situacao'] ?? __('por determinar'),
        ];

        $html = '';
        foreach (preg_split("/\n{2,}/", trim($modelo->corpo)) as $paragrafo) {
            $paragrafo = trim($paragrafo);
            if ($paragrafo === '{tabela_notas}') {
                $html .= $this->tabelaNotas($boletim);
            } elseif ($paragrafo === '{tabela_trimestral}') {
                $html .= $this->tabelaTrimestral($boletim);
            } else {
                $texto = e($paragrafo);
                foreach ($valores as $marcador => $valor) {
                    $texto = str_replace(e($marcador), '<strong>'.e(filled($valor) ? (string) $valor : '—').'</strong>', $texto);
                }
                $html .= '<p>'.nl2br($texto, false).'</p>';
            }
        }

        if (filled($modelo->rodape)) {
            $html .= '<p class="rodape-modelo">'.nl2br(e($modelo->rodape), false).'</p>';
        }

        return $html;
    }

    /**
     * @param  array<string, mixed>|null  $boletim
     */
    private function tabelaNotas(?array $boletim): string
    {
        $linhas = collect($boletim['disciplinas'] ?? [])->map(fn (array $d) => '<tr><td>'.e($d['disciplina']).'</td><td class="num">'.e((string) ($d['mfd_arredondada'] ?? '—')).'</td><td>'.e($d['classificacao']['descricao'] ?? '').'</td></tr>')->implode('');

        return '<table class="notas"><thead><tr><th>'.e(__('Disciplina')).'</th><th class="num">'.e(__('Classificação')).'</th><th>'.e(__('Por extenso')).'</th></tr></thead><tbody>'.$linhas.'</tbody></table>';
    }

    /**
     * @param  array<string, mixed>|null  $boletim
     */
    private function tabelaTrimestral(?array $boletim): string
    {
        $linhas = collect($boletim['disciplinas'] ?? [])->map(function (array $d) {
            $celulas = collect([1, 2, 3])->map(fn (int $t) => '<td class="num">'.e((string) ($d['trimestres'][$t]['mt_arredondada'] ?? $d['trimestres'][$t]['mt'] ?? '—')).'</td>')->implode('');

            return '<tr><td>'.e($d['disciplina']).'</td>'.$celulas.'<td class="num"><strong>'.e((string) ($d['mfd_arredondada'] ?? '—')).'</strong></td></tr>';
        })->implode('');

        return '<table class="notas"><thead><tr><th>'.e(__('Disciplina')).'</th><th class="num">1.º T</th><th class="num">2.º T</th><th class="num">3.º T</th><th class="num">MFD</th></tr></thead><tbody>'.$linhas.'</tbody></table>';
    }

    private function faltas(Aluno $aluno, Matricula $matricula): int
    {
        return $aluno->presencas()->whereIn('status', ['falta', 'falta_justificada'])
            ->whereHas('aula', fn ($query) => $query->whereHas('turmaDisciplina', fn ($td) => $td->where('turma_id', $matricula->turma_id)))
            ->count();
    }

    private function proximoNumero(): string
    {
        $ano = (int) today()->format('Y');
        $sufixo = '/'.$ano;
        $ultimo = DocumentoOficial::query()->where('numero', 'like', '%'.$sufixo)->lockForUpdate()->orderByDesc('id')->value('numero');

        return str_pad((string) ((int) strtok((string) $ultimo, '/') + 1), 5, '0', STR_PAD_LEFT).$sufixo;
    }

    private function novoCodigo(): string
    {
        do {
            $codigo = strtoupper(Str::random(12));
        } while (DocumentoOficial::query()->withoutGlobalScopes()->where('codigo', $codigo)->exists());

        return $codigo;
    }

    private function avisarPedidoPronto(DocumentoOficial $documento): void
    {
        $this->notificacoes->aoAluno($documento->aluno, __('Documento pronto'), __('O documento pedido (:titulo n.º :numero) está pronto: pode imprimi-lo em Pedidos à secretaria ou levantá-lo na secretaria.', [
            'titulo' => $documento->titulo, 'numero' => $documento->numero,
        ]));
    }

    /**
     * Os documentos oficiais saem sempre em português, seja qual for o idioma da interface.
     *
     * @template T
     *
     * @param  callable(): T  $gerar
     * @return T
     */
    private function emPortugues(callable $gerar): mixed
    {
        $anterior = app()->getLocale();
        app()->setLocale('pt');

        try {
            return $gerar();
        } finally {
            app()->setLocale($anterior);
        }
    }

    private function dataPorExtenso(Carbon $data): string
    {
        $meses = ['Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];

        return $data->day.' de '.$meses[$data->month - 1].' de '.$data->year;
    }
}
