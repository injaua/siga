<?php

namespace App\Modules\Identity\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Dados pessoais do próprio utilizador (nome, email e telefone).
 */
class UpdateMinhaContaRequest extends FormRequest
{
    /**
     * Qualquer utilizador autenticado edita a sua própria conta.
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
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user())],
            'telefone' => ['nullable', 'string', 'max:50'],
        ];
    }
}
