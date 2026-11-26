<?php

namespace App\Modules\Movements\Stock\Requests;

use App\Modules\Movements\Stock\Models\MovimentoStock;
use App\Shared\Support\NaEscola;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Entrada ou saída de um artigo do armazém.
 */
class SaveMovimentoStockRequest extends FormRequest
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
            'artigo_id' => ['required', 'integer', NaEscola::existe('artigos')],
            'tipo' => ['required', Rule::in(array_keys(MovimentoStock::MOTIVOS))],
            'motivo' => ['required', Rule::in(MovimentoStock::MOTIVOS[$this->input('tipo')] ?? [])],
            'quantidade' => ['required', 'numeric', 'min:0.01'],
            'custo_unitario' => ['nullable', 'numeric', 'min:0'],
            'data' => ['required', 'date', 'before_or_equal:today'],
            'documento' => ['nullable', 'string', 'max:100'],
            'terceiro' => ['nullable', 'string', 'max:255'],
            'observacoes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
