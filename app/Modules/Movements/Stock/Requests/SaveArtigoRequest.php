<?php

namespace App\Modules\Movements\Stock\Requests;

use App\Shared\Support\NaEscola;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Criação e edição: artigo de consumo do armazém (material de escritório, limpeza, cantina, laboratório…), com o stock actual.
 */
class SaveArtigoRequest extends FormRequest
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
            'codigo' => ['nullable', 'string', 'max:50', NaEscola::unico('artigos', 'codigo', $this->route('artigo'))],
            'nome' => ['required', 'string', 'max:255'],
            'categoria' => ['nullable', 'string', 'max:100'],
            'unidade' => ['required', 'string', 'max:20'],
            'stock_minimo' => ['required', 'numeric', 'min:0'],
        ];
    }
}
