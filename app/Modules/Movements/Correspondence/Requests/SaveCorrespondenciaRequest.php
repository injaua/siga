<?php

namespace App\Modules\Movements\Correspondence\Requests;

use App\Modules\Movements\Correspondence\Models\Correspondencia;
use App\Shared\Support\NaEscola;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Registo e edição de correspondência, e o despacho da correspondência recebida.
 */
class SaveCorrespondenciaRequest extends FormRequest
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
        if ($this->route()->getName() === 'correspondencias.despachar') {
            return [
                'despacho' => ['required', 'string', 'max:5000'],
                'encaminhado_para_id' => ['nullable', 'integer', NaEscola::utilizador()],
                'estado' => ['required', Rule::in(Correspondencia::ESTADOS)],
            ];
        }

        $editar = $this->route('correspondencia') !== null;

        return [
            'sentido' => [$editar ? 'prohibited' : 'required', Rule::in(Correspondencia::SENTIDOS)],
            'data' => ['required', 'date'],
            'entidade_externa' => ['required', 'string', 'max:255'],
            'assunto' => ['required', 'string', 'max:255'],
            'tipo_documento' => ['required', Rule::in(Correspondencia::TIPOS_DOCUMENTO)],
            'referencia_externa' => ['nullable', 'string', 'max:100'],
            'prioridade' => ['required', Rule::in(Correspondencia::PRIORIDADES)],
            'prazo' => ['nullable', 'date'],
            'estado' => ['sometimes', Rule::in(Correspondencia::ESTADOS)],
            'ficheiro' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:20480'],
        ];
    }
}
