<?php

namespace App\Modules\Documents\Requests;

use App\Modules\Schools\Support\ContextoEscola;
use App\Shared\Support\NaEscola;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Enviar um documento a pessoas e/ou aos utilizadores de perfis da escola, com uma mensagem.
 */
class EnviarDocumentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $escola = app(ContextoEscola::class)->escola();

        return [
            'utilizadores' => ['array', 'required_without:perfis'],
            'utilizadores.*' => ['integer', NaEscola::utilizador()],
            'perfis' => ['array', 'required_without:utilizadores'],
            'perfis.*' => ['integer', Rule::exists('perfis', 'id')->where(fn ($query) => $query
                ->where('nivel', 'escola')
                ->where(fn ($sub) => $sub->whereNull('entidade_id')->orWhereIn('entidade_id', $escola?->idsAscendentes() ?? [])))],
            'mensagem' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'utilizadores.required_without' => __('Escolha as pessoas ou os perfis a quem enviar.'),
            'perfis.required_without' => __('Escolha as pessoas ou os perfis a quem enviar.'),
        ];
    }
}
