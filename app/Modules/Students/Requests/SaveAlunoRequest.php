<?php

namespace App\Modules\Students\Requests;

use App\Modules\Schools\Support\ContextoEscola;
use App\Modules\Students\Models\Aluno;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SaveAlunoRequest extends FormRequest
{
    /**
     * O acesso é restringido à gestão (admin/secretaria) pelo middleware da rota.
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
        /** @var Aluno|null $aluno */
        $aluno = $this->route('aluno');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($aluno?->user_id)],
            'password' => ['nullable', 'string', Password::min(6)],
            'ativo' => ['sometimes', 'boolean'],
            'numero_matricula' => ['nullable', 'string', 'max:30', Rule::unique('alunos', 'numero_matricula')->where('escola_id', app(ContextoEscola::class)->id())->ignore($aluno)],
            'data_nascimento' => ['nullable', 'date', 'before:today'],
            'sexo' => ['nullable', Rule::in(['M', 'F'])],
            'bi' => ['nullable', 'string', 'max:30'],
            'naturalidade' => ['nullable', 'string', 'max:255'],
            'morada' => ['nullable', 'string', 'max:255'],
            'encarregado_nome' => ['nullable', 'string', 'max:255'],
            'encarregado_contacto' => ['nullable', 'string', 'max:30'],
            'turma_id' => ['nullable', 'integer', Rule::exists('turmas', 'id')->where('escola_id', app(ContextoEscola::class)->id())],
        ];
    }
}
