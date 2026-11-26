<?php

namespace App\Modules\Cafeteria\Requests;

use App\Modules\Cafeteria\Models\Ementa;
use App\Shared\Support\NaEscola;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Criação e edição: refeição da ementa do refeitório num dia (pequeno-almoço, almoço, lanche ou jantar).
 */
class SaveEmentaRequest extends FormRequest
{
    /**
     * O acesso é restringido pelo middleware da rota.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'data' => ['required', 'date'],
            'refeicao' => ['required', Rule::in(Ementa::REFEICOES), NaEscola::unico('ementas', 'refeicao', $this->route('ementa'))->where('data', $this->input('data'))],
            'prato' => ['required', 'string', 'max:255'],
            'descricao' => ['nullable', 'string', 'max:2000'],
            'preco' => ['required', 'numeric', 'min:0'],
        ];
    }
}
