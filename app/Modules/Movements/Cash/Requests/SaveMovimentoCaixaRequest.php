<?php

namespace App\Modules\Movements\Cash\Requests;

use App\Modules\Movements\Cash\Models\MovimentoCaixa;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Entrada ou saída manual de dinheiro (as de propinas e salários são geradas pelos módulos).
 */
class SaveMovimentoCaixaRequest extends FormRequest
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
        return [
            'tipo' => ['required', Rule::in(['entrada', 'saida'])],
            'categoria' => ['required', Rule::in(MovimentoCaixa::CATEGORIAS[$this->input('tipo')] ?? [])],
            'descricao' => ['required', 'string', 'max:255'],
            'valor' => ['required', 'numeric', 'min:0.01', 'max:999999999'],
            'data' => ['required', 'date', 'before_or_equal:today'],
            'metodo' => ['required', Rule::in(MovimentoCaixa::METODOS)],
            'conta' => ['required', Rule::in(MovimentoCaixa::CONTAS)],
            'documento' => ['nullable', 'string', 'max:100'],
        ];
    }
}
