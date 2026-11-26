<?php

namespace App\Modules\Integrations\Requests;

use App\Modules\AI\Services\AssistenteIaService;
use App\Modules\Integrations\Models\Integracao;
use App\Modules\Organizations\Models\Entidade;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Configuração de uma integração (IA, SMS, WhatsApp) da escola ou rede do utilizador, ou da
 * entidade indicada no seu âmbito.
 */
class SaveIntegracaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $tipo = Integracao::TIPOS[$this->route('tipo')] ?? null;
        $entidade = $this->entidade();

        return $tipo !== null && $entidade !== null
            && $this->user()->temPermissao($tipo['permissao'])
            && $this->user()->abrange($entidade->id);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $tipo = Integracao::TIPOS[$this->route('tipo')] ?? ['drivers' => []];

        return [
            'entidade_id' => ['nullable', 'integer', Rule::exists('entidades', 'id')],
            'activo' => ['required', 'boolean'],
            'driver' => ['nullable', Rule::in($tipo['drivers'])],
            'credenciais' => ['sometimes', 'array'],
            'credenciais.*' => ['nullable', 'string', 'max:2000'],
            'opcoes' => ['sometimes', 'array'],
            'opcoes.modelo' => ['nullable', 'string', 'max:120'],
            'opcoes.url' => ['nullable', 'url', 'max:255'],
            'opcoes.remetente' => ['nullable', 'string', 'max:60'],
            'opcoes.origem' => ['nullable', 'string', 'max:120'],
            'opcoes.max_tokens' => ['nullable', 'integer', 'between:256,64000'],
            'opcoes.funcionalidades' => ['nullable', 'array'],
            'opcoes.funcionalidades.*' => [Rule::in(AssistenteIaService::FUNCIONALIDADES)],
        ];
    }

    /**
     * Entidade cuja integração é configurada (por omissão, a do utilizador).
     */
    public function entidade(): ?Entidade
    {
        return $this->filled('entidade_id') ? Entidade::query()->find($this->integer('entidade_id')) : $this->user()->entidade;
    }
}
