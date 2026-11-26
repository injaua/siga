<?php

namespace App\Modules\Library\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Criação e edição: livro do catálogo da biblioteca, com o número de exemplares.
 */
class SaveLivroRequest extends FormRequest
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
            'titulo' => ['required', 'string', 'max:255'],
            'autor' => ['nullable', 'string', 'max:255'],
            'isbn' => ['nullable', 'string', 'max:20'],
            'editora' => ['nullable', 'string', 'max:255'],
            'ano' => ['nullable', 'integer', 'between:1500,2100'],
            'categoria' => ['nullable', 'string', 'max:100'],
            'exemplares' => ['required', 'integer', 'min:1', 'max:5000'],
            'localizacao' => ['nullable', 'string', 'max:100'],
        ];
    }
}
