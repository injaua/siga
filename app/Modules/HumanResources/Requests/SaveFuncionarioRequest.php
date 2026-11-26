<?php

namespace App\Modules\HumanResources\Requests;

use App\Modules\HumanResources\Models\Funcionario;
use App\Shared\Support\NaEscola;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Criação e edição: funcionário da escola (docente ou não docente), com os dados contratuais e salariais.
 */
class SaveFuncionarioRequest extends FormRequest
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
            'user_id' => ['nullable', 'integer', NaEscola::utilizador(), NaEscola::unico('funcionarios', 'user_id', $this->route('funcionario'))],
            'professor_id' => ['nullable', 'integer', NaEscola::existe('professores')],
            'bi' => ['nullable', 'string', 'max:30'],
            'nuit' => ['nullable', 'string', 'max:20'],
            'sexo' => ['nullable', Rule::in(['M', 'F'])],
            'data_nascimento' => ['nullable', 'date', 'before:today'],
            'contacto' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'cargo' => ['required', 'string', 'max:255'],
            'departamento' => ['nullable', 'string', 'max:100'],
            'tipo_vinculo' => ['required', Rule::in(Funcionario::VINCULOS)],
            'data_admissao' => ['required', 'date'],
            'data_saida' => ['nullable', 'date', 'after_or_equal:data_admissao'],
            'salario_base' => ['required', 'numeric', 'min:0'],
            'subsidios' => ['nullable', 'numeric', 'min:0'],
            'banco' => ['nullable', 'string', 'max:100'],
            'nib' => ['nullable', 'string', 'max:40'],
            'estado' => ['required', Rule::in(Funcionario::ESTADOS)],
        ];
    }
}
