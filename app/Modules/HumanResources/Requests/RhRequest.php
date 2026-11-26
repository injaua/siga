<?php

namespace App\Modules\HumanResources\Requests;

use App\Modules\HumanResources\Models\Ausencia;
use App\Modules\HumanResources\Models\Candidatura;
use App\Modules\HumanResources\Models\Funcionario;
use App\Shared\Support\NaEscola;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Pedidos de recursos humanos: candidaturas, contratação, ausências e salários.
 */
class RhRequest extends FormRequest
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
        $ausencia = [
            'tipo' => ['required', Rule::in(Ausencia::TIPOS)],
            'inicio' => ['required', 'date'],
            'fim' => ['required', 'date', 'after_or_equal:inicio'],
            'motivo' => ['nullable', 'string', 'max:255'],
        ];

        return match ($this->route()->getName()) {
            'candidaturas.store' => [
                'vaga_id' => ['required', 'integer', NaEscola::existe('vagas')],
                'nome' => ['required', 'string', 'max:255'],
                'contacto' => ['nullable', 'string', 'max:50'],
                'email' => ['nullable', 'email', 'max:255'],
                'observacoes' => ['nullable', 'string', 'max:2000'],
                'cv' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
            ],
            'candidaturas.update' => [
                'estado' => ['required', Rule::in(array_diff(Candidatura::ESTADOS, ['contratada']))],
                'observacoes' => ['nullable', 'string', 'max:2000'],
            ],
            'candidaturas.contratar' => [
                'cargo' => ['nullable', 'string', 'max:255'],
                'departamento' => ['nullable', 'string', 'max:100'],
                'tipo_vinculo' => ['required', Rule::in(Funcionario::VINCULOS)],
                'data_admissao' => ['required', 'date'],
                'salario_base' => ['required', 'numeric', 'min:0'],
            ],
            'ausencias.store' => [...$ausencia, 'funcionario_id' => ['required', 'integer', NaEscola::existe('funcionarios')], 'aprovar' => ['sometimes', 'boolean']],
            'ausencias.decidir' => ['aprovada' => ['required', 'boolean'], 'observacao' => ['nullable', 'string', 'max:255']],
            'rh.eu.ausencias.store' => $ausencia,
            'salarios.processar' => ['referencia' => ['required', 'date_format:Y-m']],
            default => [],
        };
    }
}
