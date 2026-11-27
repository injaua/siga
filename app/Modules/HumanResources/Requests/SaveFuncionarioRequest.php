<?php

namespace App\Modules\HumanResources\Requests;

use App\Modules\HumanResources\Models\Funcionario;
use App\Modules\HumanResources\Services\FuncionarioService;
use App\Shared\Support\NaEscola;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Criação e edição: funcionário da escola (docente ou não docente), com os dados contratuais e
 * salariais. Com um perfil (perfil_id), o funcionário fica com conta de acesso: na criação da
 * conta o email e a senha são obrigatórios.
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
        /** @var Funcionario|null $funcionario */
        $funcionario = $this->route('funcionario');
        $criaConta = $this->filled('perfil_id') && $funcionario?->user_id === null;
        $perfis = app(FuncionarioService::class)->perfisAtribuiveis($this->user())->modelKeys();

        return [
            'perfil_id' => ['nullable', 'integer', Rule::in($perfis), 'prohibits:user_id'],
            'password' => [$criaConta ? 'required' : 'nullable', 'string', Password::min(6)],
            'nome' => ['required', 'string', 'max:255'],
            'user_id' => ['nullable', 'integer', NaEscola::utilizador(), NaEscola::unico('funcionarios', 'user_id', $this->route('funcionario'))],
            'professor_id' => ['nullable', 'integer', NaEscola::existe('professores')],
            'bi' => ['nullable', 'string', 'max:30'],
            'nuit' => ['nullable', 'string', 'max:20'],
            'sexo' => ['nullable', Rule::in(['M', 'F'])],
            'data_nascimento' => ['nullable', 'date', 'before:today'],
            'contacto' => ['nullable', 'string', 'max:50'],
            'email' => [$criaConta ? 'required' : 'nullable', 'email', 'max:255', ...($criaConta ? [Rule::unique('users', 'email')] : [])],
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

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'perfil_id.in' => __('Este perfil não pode ser atribuído aqui.'),
            'email.unique' => __('Já existe uma conta com este email.'),
        ];
    }
}
