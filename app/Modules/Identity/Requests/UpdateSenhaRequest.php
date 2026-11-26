<?php

namespace App\Modules\Identity\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Alteração da senha do próprio utilizador: exige a senha actual e a confirmação da nova.
 */
class UpdateSenhaRequest extends FormRequest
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
            'senha_actual' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', Password::min(6), 'confirmed', 'different:senha_actual'],
        ];
    }
}
