<?php

namespace App\Modules\Planning\Services;

use App\Modules\Audit\Services\AuditoriaService;
use App\Modules\Documents\Models\Documento;
use App\Modules\Documents\Models\EnvioDocumento;
use App\Modules\Documents\Services\DocumentoService;
use App\Modules\Identity\Models\User;
use App\Modules\Planning\Enums\TipoPlanificacao;
use App\Modules\Planning\Models\DocumentoPlanificacao;
use App\Modules\Planning\Models\PastaPlanificacao;
use App\Modules\Schools\Support\ContextoEscola;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Arquivo da planificação: os programas de ensino e os planos analíticos e quinzenais são
 * ficheiros Word ou PDF, guardados na pasta do seu tipo ou em subpastas. Os ficheiros Word são
 * convertidos em PDF (LibreOffice) para se pré-visualizarem e imprimirem no navegador; enviam-se
 * às pessoas pela caixa de Documentos, e os documentos recebidos guardam-se no arquivo.
 */
class ArquivoPlanificacaoService
{
    public function __construct(
        private readonly AmbitoPlanificacao $ambito,
        private readonly AuditoriaService $auditoria,
        private readonly ContextoEscola $contexto,
        private readonly DocumentoService $documentos,
        private readonly ExtractorDocumento $extractor,
    ) {}

    /**
     * @param  array{nome: string, pasta_pai_id?: int|null}  $dados
     */
    public function guardarPasta(TipoPlanificacao $tipo, array $dados, User $autor, ?PastaPlanificacao $pasta = null): PastaPlanificacao
    {
        $pai = filled($dados['pasta_pai_id'] ?? null) ? $this->pasta($tipo, (int) $dados['pasta_pai_id']) : null;

        if ($pasta !== null && $pai !== null && collect($pai->caminho())->contains('id', $pasta->id)) {
            throw ValidationException::withMessages(['pasta_pai_id' => __('Não pode mover uma pasta para dentro de si mesma.')]);
        }

        $repetida = PastaPlanificacao::query()->where('tipo', $tipo->value)->where('pasta_pai_id', $pai?->id)
            ->where('nome', $dados['nome'])->when($pasta, fn ($query) => $query->whereKeyNot($pasta->id))->exists();

        if ($repetida) {
            throw ValidationException::withMessages(['nome' => __('Já existe uma pasta com este nome aqui.')]);
        }

        $pasta ??= new PastaPlanificacao(['tipo' => $tipo, 'user_id' => $autor->id]);
        $pasta->fill(['nome' => $dados['nome'], 'pasta_pai_id' => $pai?->id])->save();

        return $pasta;
    }

    /**
     * Só se eliminam pastas vazias (para não apagar documentos por engano).
     */
    public function eliminarPasta(PastaPlanificacao $pasta): void
    {
        if ($pasta->subpastas()->exists() || $pasta->documentos()->exists()) {
            throw ValidationException::withMessages(['pasta' => __('A pasta não está vazia. Mova ou elimine primeiro o seu conteúdo.')]);
        }

        $pasta->delete();
    }

    public function pasta(TipoPlanificacao $tipo, int $id): PastaPlanificacao
    {
        return PastaPlanificacao::query()->where('tipo', $tipo->value)->findOrFail($id);
    }

    /**
     * Dependência e dados do documento segundo o tipo: o programa é de uma classe; o plano
     * analítico depende de um programa (herda a classe) e é de uma disciplina, ano e trimestre;
     * o plano quinzenal depende de um plano analítico (herda também o ano e o
     * trimestre) e cobre um período de até duas semanas dentro do ano lectivo.
     *
     * @param  array<string, mixed>  $dados
     * @return array{documento_pai_id: int|null, classe: int, disciplina_id: int|null, ano_lectivo_id: int|null, trimestre: int|null, data_inicio: string|null, data_fim: string|null}
     *
     * @throws ValidationException
     */
    public function dependencias(TipoPlanificacao $tipo, array $dados, User $user): array
    {
        $pai = null;

        if ($tipo !== TipoPlanificacao::Programa) {
            $pai = DocumentoPlanificacao::query()->where('tipo', $tipo->pai()->value)->find($dados['documento_pai_id'] ?? 0);

            if ($pai === null) {
                throw ValidationException::withMessages(['documento_pai_id' => __('Escolha o :documento de que este depende.', ['documento' => mb_strtolower($tipo->pai()->label())])]);
            }
        }

        $resultado = match ($tipo) {
            TipoPlanificacao::Programa => [
                'documento_pai_id' => null, 'classe' => (int) $dados['classe'], 'disciplina_id' => null,
                'ano_lectivo_id' => null, 'trimestre' => null, 'data_inicio' => null, 'data_fim' => null,
            ],
            TipoPlanificacao::Analitico => [
                'documento_pai_id' => $pai->id, 'classe' => $pai->classe, 'disciplina_id' => (int) $dados['disciplina_id'],
                'ano_lectivo_id' => (int) $dados['ano_lectivo_id'], 'trimestre' => (int) $dados['trimestre'], 'data_inicio' => null, 'data_fim' => null,
            ],
            default => [
                'documento_pai_id' => $pai->id, 'classe' => $pai->classe, 'disciplina_id' => $pai->disciplina_id,
                'ano_lectivo_id' => $pai->ano_lectivo_id, 'trimestre' => $pai->trimestre,
                'data_inicio' => $dados['data_inicio'], 'data_fim' => $dados['data_fim'],
            ],
        };

        if ($tipo === TipoPlanificacao::Quinzenal && $pai->anoLectivo?->data_inicio && $pai->anoLectivo?->data_fim
            && ($resultado['data_inicio'] < $pai->anoLectivo->data_inicio->toDateString() || $resultado['data_fim'] > $pai->anoLectivo->data_fim->toDateString())) {
            throw ValidationException::withMessages(['data_inicio' => __('O período tem de estar dentro do ano lectivo :ano (:inicio a :fim).', [
                'ano' => $pai->anoLectivo->ano,
                'inicio' => $pai->anoLectivo->data_inicio->format('d/m/Y'),
                'fim' => $pai->anoLectivo->data_fim->format('d/m/Y'),
            ])]);
        }

        if (! $this->ambito->gereArquivoDe($user, $resultado['classe'], $resultado['disciplina_id'])) {
            throw ValidationException::withMessages([match ($tipo) {
                TipoPlanificacao::Programa => 'classe',
                TipoPlanificacao::Analitico => 'disciplina_id',
                default => 'documento_pai_id',
            } => $resultado['disciplina_id'] ? __('Não pode gerir os documentos desta classe e disciplina.') : __('Não pode gerir os documentos desta classe.')]);
        }

        return $resultado;
    }

    /**
     * Altera o título, a pasta e (se nenhum documento depender deste) a dependência e os dados.
     *
     * @param  array<string, mixed>  $dados
     *
     * @throws ValidationException
     */
    public function actualizar(DocumentoPlanificacao $documento, array $dados, User $user): DocumentoPlanificacao
    {
        $campos = array_intersect_key($dados, array_flip(['titulo']));

        if (array_key_exists('pasta_id', $dados)) {
            $campos['pasta_id'] = $dados['pasta_id'] ? $this->pasta($documento->tipo, (int) $dados['pasta_id'])->id : null;
        }

        if (array_intersect_key($dados, array_flip(['classe', 'disciplina_id', 'documento_pai_id', 'ano_lectivo_id', 'trimestre', 'data_inicio', 'data_fim'])) !== []) {
            $novas = $this->dependencias($documento->tipo, $dados, $user);
            $actuais = $documento->only(array_keys($novas));
            $actuais['data_inicio'] = $documento->data_inicio?->toDateString();
            $actuais['data_fim'] = $documento->data_fim?->toDateString();

            if ($novas != $actuais && $this->temDependentes($documento)) {
                throw ValidationException::withMessages(['documento' => __('Há documentos que dependem deste: altere-os ou elimine-os primeiro.')]);
            }

            $campos = [...$campos, ...$novas];
        }

        $documento->update($campos);

        return $documento;
    }

    public function temDependentes(DocumentoPlanificacao $documento): bool
    {
        return $documento->filhos()->exists() || $documento->planosAula()->exists();
    }

    /**
     * @param  array<string, mixed>  $dependencias  resultado de dependencias()
     */
    public function carregar(TipoPlanificacao $tipo, ?PastaPlanificacao $pasta, UploadedFile $ficheiro, ?string $titulo, User $autor, array $dependencias = []): DocumentoPlanificacao
    {
        return $this->registar($tipo, $pasta, $titulo ?: pathinfo($ficheiro->getClientOriginalName(), PATHINFO_FILENAME), $autor, $dependencias, [
            'ficheiro_path' => $ficheiro->store($this->directorio($tipo)),
            'nome_original' => $ficheiro->getClientOriginalName(),
            'mime' => $ficheiro->getClientMimeType(),
            'tamanho' => $ficheiro->getSize(),
        ]);
    }

    /**
     * Guarda no arquivo uma cópia de um documento recebido pela caixa de Documentos.
     */
    /**
     * @param  array<string, mixed>  $dependencias  resultado de dependencias()
     */
    public function guardarRecebido(TipoPlanificacao $tipo, ?PastaPlanificacao $pasta, EnvioDocumento $envio, User $autor, array $dependencias = []): DocumentoPlanificacao
    {
        $origem = $envio->documento;
        $extensao = strtolower(pathinfo($origem->nome_original, PATHINFO_EXTENSION));

        if (! in_array($extensao, ['pdf', 'doc', 'docx', 'odt'], true)) {
            throw ValidationException::withMessages(['envio' => __('Só se guardam no arquivo ficheiros Word ou PDF.')]);
        }

        $destino = $this->directorio($tipo).'/'.Str::random(40).'.'.$extensao;
        Storage::copy($origem->ficheiro_path, $destino);
        $envio->update(['lido_em' => $envio->lido_em ?? now()]);

        return $this->registar($tipo, $pasta, $origem->titulo, $autor, $dependencias, [
            'ficheiro_path' => $destino,
            'nome_original' => $origem->nome_original,
            'mime' => $origem->mime,
            'tamanho' => $origem->tamanho,
        ]);
    }

    /**
     * @throws ValidationException
     */
    public function eliminar(DocumentoPlanificacao $documento): void
    {
        if ($this->temDependentes($documento)) {
            throw ValidationException::withMessages(['documento' => __('Há documentos que dependem deste (:filhos): elimine-os primeiro.', [
                'filhos' => $documento->tipo === TipoPlanificacao::Quinzenal ? __('planos de aula') : mb_strtolower($documento->tipo === TipoPlanificacao::Programa ? __('Planos analíticos') : __('Planos quinzenais')),
            ])]);
        }

        Storage::delete(array_filter([$documento->ficheiro_path, $documento->pdf_path]));

        $this->auditoria->registar('planificacao.arquivo.eliminado', __(':tipo eliminado do arquivo: :titulo', [
            'tipo' => $documento->tipo->label(), 'titulo' => $documento->titulo,
        ]), $documento);

        $documento->delete();
    }

    /**
     * Envia o documento pela caixa de Documentos: uma cópia do ficheiro fica como documento
     * privado de quem envia, e os destinatários recebem-na em "Recebidos".
     *
     * @param  list<int>  $utilizadores
     * @param  list<int>  $perfis
     */
    public function enviar(DocumentoPlanificacao $documento, User $remetente, array $utilizadores, array $perfis, ?string $mensagem): int
    {
        $extensao = pathinfo($documento->nome_original, PATHINFO_EXTENSION);
        $copia = 'documentos/'.$documento->escola_id.'/'.Str::random(40).($extensao ? ".{$extensao}" : '');
        Storage::copy($documento->ficheiro_path, $copia);

        try {
            return DB::transaction(function () use ($documento, $remetente, $utilizadores, $perfis, $mensagem, $copia) {
                $enviado = Documento::query()->create([
                    'user_id' => $remetente->id,
                    'titulo' => $documento->titulo,
                    'categoria' => $documento->tipo->label(),
                    'ficheiro_path' => $copia,
                    'nome_original' => $documento->nome_original,
                    'mime' => $documento->mime,
                    'tamanho' => $documento->tamanho,
                    'visibilidade' => 'privado',
                ]);

                return $this->documentos->enviar($enviado, $remetente, $utilizadores, $perfis, $mensagem);
            });
        } catch (Throwable $erro) {
            Storage::delete($copia);

            throw $erro;
        }
    }

    /**
     * Ficheiro a mostrar na pré-visualização: o PDF original, ou a cópia em PDF de um ficheiro
     * Word (gerada uma vez e guardada). Sem conversão possível, devolve o texto em HTML.
     *
     * @return array{pdf: string}|array{html: string}
     */
    public function preVisualizacao(DocumentoPlanificacao $documento): array
    {
        if ($documento->isPdf()) {
            return ['pdf' => $documento->ficheiro_path];
        }

        if ($documento->pdf_path && Storage::exists($documento->pdf_path)) {
            return ['pdf' => $documento->pdf_path];
        }

        $pdf = $this->converterEmPdf($documento);

        if ($pdf !== null) {
            $documento->update(['pdf_path' => $pdf]);

            return ['pdf' => $pdf];
        }

        return ['html' => $this->html($documento)];
    }

    private function converterEmPdf(DocumentoPlanificacao $documento): ?string
    {
        $soffice = collect(['soffice', 'libreoffice'])->map(fn (string $nome) => trim(Process::run(['which', $nome])->output()))->first(fn (string $caminho) => $caminho !== '');

        if ($soffice === null || ! Storage::exists($documento->ficheiro_path)) {
            return null;
        }

        // Na pasta temporária do sistema: o LibreOffice não cria o seu perfil em caminhos com
        // caracteres especiais (ex.: "$") nem em alguns discos montados.
        $pasta = rtrim(sys_get_temp_dir(), '/').'/siga-conversao-'.Str::uuid();
        $extensao = strtolower(pathinfo($documento->nome_original, PATHINFO_EXTENSION)) ?: 'docx';
        File::ensureDirectoryExists($pasta);
        File::put("{$pasta}/documento.{$extensao}", Storage::get($documento->ficheiro_path));

        try {
            // Perfil próprio do LibreOffice em cada conversão (evita o bloqueio do perfil do utilizador).
            Process::timeout(120)->env(['HOME' => $pasta])->run([
                $soffice, '-env:UserInstallation=file://'.$pasta.'/perfil', '--headless', '--convert-to', 'pdf', '--outdir', $pasta, "{$pasta}/documento.{$extensao}",
            ]);

            if (! File::exists("{$pasta}/documento.pdf")) {
                return null;
            }

            $destino = $this->directorio($documento->tipo).'/pdf/'.Str::random(40).'.pdf';
            Storage::put($destino, File::get("{$pasta}/documento.pdf"));

            return $destino;
        } finally {
            File::deleteDirectory($pasta);
        }
    }

    /**
     * Texto e tabelas do documento Word em HTML simples (quando o servidor não converte em PDF).
     */
    private function html(DocumentoPlanificacao $documento): string
    {
        try {
            $ficheiro = new UploadedFile(Storage::path($documento->ficheiro_path), $documento->nome_original, $documento->mime, null, true);
            $blocos = $this->extractor->blocos($ficheiro);
        } catch (Throwable) {
            return '<p>'.e(__('Não foi possível pré-visualizar este ficheiro. Descarregue-o para o abrir.')).'</p>';
        }

        return collect($blocos)->map(fn (array $bloco) => match ($bloco['tipo']) {
            'paragrafo' => trim($bloco['texto']) === '' ? '' : '<p>'.nl2br(e($bloco['texto'])).'</p>',
            'tabela' => '<table>'.collect($bloco['linhas'])->map(fn (array $linha) => '<tr>'.collect($linha)
                ->map(fn (array $celula) => '<td>'.nl2br(e($celula['texto'])).'</td>')->join('').'</tr>')->join('').'</table>',
            'pagina' => '<pre>'.e(implode("\n", $bloco['linhas'])).'</pre>',
            default => '',
        })->join("\n");
    }

    /**
     * @param  array<string, mixed>  $dependencias
     * @param  array{ficheiro_path: string, nome_original: string, mime: string|null, tamanho: int}  $ficheiro
     */
    private function registar(TipoPlanificacao $tipo, ?PastaPlanificacao $pasta, string $titulo, User $autor, array $dependencias, array $ficheiro): DocumentoPlanificacao
    {
        $documento = DocumentoPlanificacao::query()->create([
            ...$dependencias,
            ...$ficheiro,
            'tipo' => $tipo,
            'pasta_id' => $pasta?->id,
            'titulo' => $titulo,
            'user_id' => $autor->id,
        ]);

        $this->auditoria->registar('planificacao.arquivo.carregado', __(':tipo carregado no arquivo: :titulo', [
            'tipo' => $tipo->label(), 'titulo' => $titulo,
        ]), $documento);

        return $documento;
    }

    private function directorio(TipoPlanificacao $tipo): string
    {
        return 'planificacao/'.$this->contexto->id().'/'.$tipo->value;
    }
}
