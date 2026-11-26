<?php

namespace App\Modules\Transport\Requests;

use App\Shared\Support\NaEscola;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Criação e edição: rota do transporte escolar: viatura, motorista, turno, horário, paragens e valor mensal.
 */
class SaveRotaRequest extends FormRequest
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
            'nome' => ['required', 'string', 'max:255'],
            'viatura_id' => ['nullable', 'integer', NaEscola::existe('viaturas')],
            'motorista_id' => ['nullable', 'integer', NaEscola::existe('funcionarios')],
            'turno' => ['nullable', 'string', 'max:20'],
            'hora_partida' => ['nullable', 'date_format:H:i,H:i:s'],
            'hora_regresso' => ['nullable', 'date_format:H:i,H:i:s'],
            'paragens' => ['nullable', 'string', 'max:3000'],
            'valor_mensal' => ['required', 'numeric', 'min:0'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }
}
