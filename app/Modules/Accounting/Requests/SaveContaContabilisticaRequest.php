<?php

namespace App\Modules\Accounting\Requests;

use App\Modules\Accounting\Models\ContaContabilistica;
use App\Shared\Support\NaEscola;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Criação e edição: conta do plano de contas simplificado da escola (inspirado no PGC-NIRF de Moçambique).
 */
class SaveContaContabilisticaRequest extends FormRequest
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
            'codigo' => ['required', 'string', 'max:20', NaEscola::unico('contas_contabilisticas', 'codigo', $this->route('conta'))],
            'nome' => ['required', 'string', 'max:255'],
            'tipo' => ['required', Rule::in(ContaContabilistica::TIPOS)],
        ];
    }
}
