<?php

namespace App\Modules\Branding\Services;

use App\Modules\Audit\Services\AuditoriaService;
use App\Modules\Branding\Models\IdentidadeVisual;
use App\Modules\Organizations\Models\Entidade;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;

/**
 * Identidade visual de cada nível e a sua herança: para uma escola, cada campo vazio herda
 * da rede a que pertence, depois da plataforma e, por fim, dos valores por omissão do sistema.
 */
class IdentidadeVisualService
{
    /**
     * Disco onde ficam os logótipos e favicons (servidos publicamente em /storage).
     */
    public const DISCO = 'public';

    public function __construct(private readonly AuditoriaService $auditoria) {}

    /**
     * Valores por omissão do sistema (quando nenhum nível os define).
     *
     * @return array<string, string|null>
     */
    public static function padroes(): array
    {
        return [
            'nome' => config('app.name'),
            'sigla' => null,
            'slogan' => 'Sistema Integrado de Gestão Académica',
            'cor_primaria' => '#1f56d6',
            'cor_secundaria' => '#142a5c',
            'email' => null,
            'telefone' => null,
            'website' => null,
            'rodape' => null,
            'logo_url' => null,
            'favicon_url' => null,
        ];
    }

    /**
     * Registo próprio de um nível (nula = plataforma), ainda por guardar se não existir.
     */
    public function propria(?Entidade $entidade): IdentidadeVisual
    {
        return IdentidadeVisual::query()->firstOrNew(['entidade_id' => $entidade?->id]);
    }

    /**
     * Identidade resultante para o nível indicado (nula = plataforma), com a herança aplicada.
     *
     * @return array<string, string|null>
     */
    public function efectiva(?Entidade $entidade): array
    {
        return $this->combinar($this->cadeia($entidade));
    }

    /**
     * O que o nível herda dos níveis acima (para mostrar como sugestão nos campos vazios).
     *
     * @return array<string, string|null>
     */
    public function herdada(?Entidade $entidade): array
    {
        return $this->combinar(array_slice($this->cadeia($entidade), 1));
    }

    /**
     * Guarda os campos e as imagens; "remover" lista as imagens a retirar (logo, favicon).
     *
     * @param  array<string, mixed>  $dados
     * @param  array<string, UploadedFile>  $imagens
     * @param  list<string>  $remover
     */
    public function actualizar(IdentidadeVisual $identidade, array $dados, array $imagens = [], array $remover = []): IdentidadeVisual
    {
        $identidade->fill(Arr::only($dados, IdentidadeVisual::CAMPOS));
        $pasta = 'identidade/'.($identidade->entidade_id ?? 'plataforma');

        foreach (IdentidadeVisual::IMAGENS as $campo => $coluna) {
            if (isset($imagens[$campo]) || in_array($campo, $remover, true)) {
                $this->apagarFicheiro($identidade->{$coluna});
                $identidade->{$coluna} = isset($imagens[$campo]) ? $imagens[$campo]->store($pasta, self::DISCO) : null;
            }
        }

        $identidade->save();

        $this->auditoria->registar('identidade.actualizada', __('Identidade visual actualizada: :nome', [
            'nome' => $identidade->entidade?->nome ?? __('Plataforma'),
        ]), $identidade, Arr::only($dados, IdentidadeVisual::CAMPOS), $identidade->entidade_id);

        return $identidade;
    }

    public static function url(?string $caminho): ?string
    {
        return $caminho ? Storage::disk(self::DISCO)->url($caminho) : null;
    }

    /**
     * Registos do nível e dos níveis acima, do mais próximo para o mais geral.
     *
     * @return list<IdentidadeVisual|null>
     */
    private function cadeia(?Entidade $entidade): array
    {
        $niveis = array_values(array_unique(array_filter([$entidade?->id, $entidade?->rede_id])));
        $registos = IdentidadeVisual::query()
            ->whereIn('entidade_id', $niveis)
            ->orWhereNull('entidade_id')
            ->get();

        return [
            ...array_map(fn (int $id) => $registos->firstWhere('entidade_id', $id), $niveis),
            $registos->firstWhere('entidade_id', null),
        ];
    }

    /**
     * @param  list<IdentidadeVisual|null>  $cadeia
     * @return array<string, string|null>
     */
    private function combinar(array $cadeia): array
    {
        $resultado = self::padroes();

        foreach (array_reverse(array_filter($cadeia)) as $identidade) {
            foreach (IdentidadeVisual::CAMPOS as $campo) {
                if (filled($identidade->{$campo})) {
                    $resultado[$campo] = $identidade->{$campo};
                }
            }

            foreach (IdentidadeVisual::IMAGENS as $campo => $coluna) {
                if (filled($identidade->{$coluna})) {
                    $resultado[$campo.'_url'] = self::url($identidade->{$coluna});
                }
            }
        }

        return $resultado;
    }

    private function apagarFicheiro(?string $caminho): void
    {
        if ($caminho !== null) {
            Storage::disk(self::DISCO)->delete($caminho);
        }
    }
}
