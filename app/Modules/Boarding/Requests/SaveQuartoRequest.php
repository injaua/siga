<?php

namespace App\Modules\Boarding\Requests;

use App\Shared\Support\NaEscola;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Criação e edição: quarto (ou dormitório) do internato, com a capacidade e o sexo dos alunos que o ocupam.
 */
class SaveQuartoRequest extends FormRequest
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
            'nome' => ['required', 'string', 'max:60', NaEscola::unico('quartos_internato', 'nome', $this->route('quarto'))],
            'bloco' => ['nullable', 'string', 'max:60'],
            'capacidade' => ['required', 'integer', 'between:1,200'],
            'sexo' => ['nullable', Rule::in(['M', 'F'])],
            'activo' => ['sometimes', 'boolean'],
            'observacoes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
