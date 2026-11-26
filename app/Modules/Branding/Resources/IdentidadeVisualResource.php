<?php

namespace App\Modules\Branding\Resources;

use App\Modules\Branding\Models\IdentidadeVisual;
use App\Modules\Branding\Services\IdentidadeVisualService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Valores próprios de um nível, o que herda dos níveis acima e o resultado final.
 *
 * @mixin IdentidadeVisual
 */
class IdentidadeVisualResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $servico = app(IdentidadeVisualService::class);
        $entidade = $this->entidade;

        return [
            'entidade_id' => $this->entidade_id,
            'nivel' => $entidade?->nivel->value ?? 'plataforma',
            'nivel_label' => $entidade?->nivel->label() ?? __('Plataforma'),
            'entidade' => $entidade?->nome,
            ...collect(IdentidadeVisual::CAMPOS)->mapWithKeys(fn (string $campo) => [$campo => $this->{$campo}])->all(),
            'logo_url' => IdentidadeVisualService::url($this->logo_path),
            'favicon_url' => IdentidadeVisualService::url($this->favicon_path),
            'herdada' => $servico->herdada($entidade),
            'efectiva' => $servico->efectiva($entidade),
        ];
    }
}
