<?php

namespace App\Modules\Branding\Requests;

use App\Modules\Branding\Models\IdentidadeVisual;
use App\Modules\Branding\Services\IdentidadeVisualService;
use App\Modules\Organizations\Models\Entidade;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

/**
 * Identidade visual de um nível: a do próprio utilizador ou, com "entidade_id", a de uma
 * escola ou rede no seu âmbito. Os campos vazios herdam do nível acima.
 */
class UpdateIdentidadeVisualRequest extends FormRequest
{
    private const COR = 'regex:/^#[0-9a-fA-F]{6}$/';

    public function authorize(): bool
    {
        return $this->user()->can('configurar', $this->identidade());
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'entidade_id' => ['nullable', 'integer', Rule::exists('entidades', 'id')],
            'nome' => ['nullable', 'string', 'max:100'],
            'sigla' => ['nullable', 'string', 'max:12'],
            'slogan' => ['nullable', 'string', 'max:255'],
            'cor_primaria' => ['nullable', 'string', self::COR],
            'cor_secundaria' => ['nullable', 'string', self::COR],
            'email' => ['nullable', 'email', 'max:255'],
            'telefone' => ['nullable', 'string', 'max:50'],
            'website' => ['nullable', 'url', 'max:255'],
            'rodape' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'favicon' => ['nullable', 'file', 'mimes:png,ico,svg', 'max:512'],
            'remover' => ['sometimes', 'array'],
            'remover.*' => [Rule::in(array_keys(IdentidadeVisual::IMAGENS))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cor_primaria.regex' => __('Indique a cor no formato #RRGGBB.'),
            'cor_secundaria.regex' => __('Indique a cor no formato #RRGGBB.'),
        ];
    }

    /**
     * Identidade a configurar: a da entidade indicada, ou a do nível do utilizador.
     */
    public function identidade(): IdentidadeVisual
    {
        $entidade = $this->filled('entidade_id')
            ? Entidade::query()->find($this->integer('entidade_id'))
            : $this->user()->entidade;

        return app(IdentidadeVisualService::class)->propria($entidade)->setRelation('entidade', $entidade);
    }

    /**
     * @return array<string, UploadedFile>
     */
    public function imagens(): array
    {
        return array_filter(['logo' => $this->file('logo'), 'favicon' => $this->file('favicon')]);
    }
}
