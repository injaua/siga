<?php

namespace App\Modules\Calendar\Requests;

use App\Modules\Calendar\Models\Evento;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Criação e edição: evento da agenda escolar (reunião, actividade, avaliação, exame, feriado…), com o público a que
 */
class SaveEventoRequest extends FormRequest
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
            'tipo' => ['required', Rule::in(Evento::TIPOS)],
            'inicio' => ['required', 'date'],
            'fim' => ['nullable', 'date', 'after_or_equal:inicio'],
            'local' => ['nullable', 'string', 'max:255'],
            'descricao' => ['nullable', 'string', 'max:5000'],
            'publico' => ['required', Rule::in(Evento::PUBLICOS)],
            'acta' => ['nullable', 'string', 'max:100000'],
        ];
    }
}
