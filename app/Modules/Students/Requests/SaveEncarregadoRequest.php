<?php

namespace App\Modules\Students\Requests;

use App\Modules\Students\Models\Encarregado;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SaveEncarregadoRequest extends FormRequest
{
    /**
     * O acesso é restringido à gestão (admin/secretaria) pelo middleware da rota.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Ao associar, o email pode já pertencer a um encarregado existente (outro educando);
     * ao editar, o email tem de ser único excepto para o próprio.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Encarregado|null $encarregado */
        $encarregado = $this->route('encarregado');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => array_filter([
                'required', 'email', 'max:255',
                $encarregado ? Rule::unique('users', 'email')->ignore($encarregado->user_id) : null,
            ]),
            'password' => ['nullable', 'string', Password::min(6)],
            'ativo' => ['sometimes', 'boolean'],
            'contacto' => ['nullable', 'string', 'max:30'],
            'profissao' => ['nullable', 'string', 'max:100'],
            'parentesco' => ['nullable', 'string', 'max:30'],
        ];
    }
}
