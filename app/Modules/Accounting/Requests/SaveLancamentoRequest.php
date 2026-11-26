<?php

namespace App\Modules\Accounting\Requests;

use App\Shared\Support\NaEscola;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Lançamento manual (ex.: abertura, regularizações, amortizações).
 */
class SaveLancamentoRequest extends FormRequest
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
            'data' => ['required', 'date'],
            'descricao' => ['required', 'string', 'max:255'],
            'linhas' => ['required', 'array', 'min:2'],
            'linhas.*.conta_id' => ['required', 'integer', NaEscola::existe('contas_contabilisticas')],
            'linhas.*.debito' => ['nullable', 'numeric', 'min:0'],
            'linhas.*.credito' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
