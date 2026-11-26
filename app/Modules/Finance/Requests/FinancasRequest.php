<?php

namespace App\Modules\Finance\Requests;

use App\Modules\Movements\Cash\Models\MovimentoCaixa;
use App\Shared\Support\NaEscola;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Pedidos do módulo de finanças: emissão de cobranças (em lote ou individual) e pagamentos.
 */
class FinancasRequest extends FormRequest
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
        return match ($this->route()->getName()) {
            'cobrancas.gerar' => [
                'rubrica_id' => ['required', 'integer', NaEscola::existe('rubricas')],
                'referencia' => ['required', 'string', 'max:20'],
                'vencimento' => ['required', 'date'],
                'classe' => ['nullable', 'integer', 'between:1,13'],
                'turma_id' => ['nullable', 'integer', NaEscola::existe('turmas')],
            ],
            'cobrancas.store' => [
                'aluno_id' => ['required', 'integer', NaEscola::existe('alunos')],
                'rubrica_id' => ['nullable', 'integer', NaEscola::existe('rubricas')],
                'descricao' => ['required', 'string', 'max:255'],
                'referencia' => ['nullable', 'string', 'max:20'],
                'valor' => ['required', 'numeric', 'min:0.01'],
                'vencimento' => ['required', 'date'],
            ],
            'pagamentos.store' => [
                'valor' => ['required', 'numeric', 'min:0.01'],
                'data' => ['required', 'date', 'before_or_equal:today'],
                'metodo' => ['required', Rule::in(MovimentoCaixa::METODOS)],
                'referencia' => ['nullable', 'string', 'max:100'],
            ],
            default => [],
        };
    }
}
