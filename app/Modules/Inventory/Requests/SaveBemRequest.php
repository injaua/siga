<?php

namespace App\Modules\Inventory\Requests;

use App\Modules\Inventory\Models\Bem;
use App\Shared\Support\NaEscola;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Criação e edição: bem do património da escola (mobiliário, equipamento, viaturas…).
 */
class SaveBemRequest extends FormRequest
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
            'codigo' => ['nullable', 'string', 'max:50', NaEscola::unico('bens', 'codigo', $this->route('bem'))],
            'nome' => ['required', 'string', 'max:255'],
            'categoria' => ['nullable', 'string', 'max:100'],
            'localizacao' => ['nullable', 'string', 'max:255'],
            'estado' => ['required', Rule::in(Bem::ESTADOS)],
            'data_aquisicao' => ['nullable', 'date'],
            'valor_aquisicao' => ['nullable', 'numeric', 'min:0'],
            'fornecedor' => ['nullable', 'string', 'max:255'],
            'numero_serie' => ['nullable', 'string', 'max:100'],
            'responsavel' => ['nullable', 'string', 'max:255'],
            'observacoes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
