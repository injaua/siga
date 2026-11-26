<?php

namespace App\Modules\Calendar\Requests;

use App\Modules\Calendar\Models\PeriodoCalendario;
use App\Shared\Support\NaEscola;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Criação e edição: período do calendário escolar oficial: trimestres, interrupções lectivas, feriados, épocas de exames e de matrículas.
 */
class SavePeriodoCalendarioRequest extends FormRequest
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
            'ano_lectivo_id' => ['required', 'integer', NaEscola::existe('anos_lectivos')],
            'tipo' => ['required', Rule::in(PeriodoCalendario::TIPOS)],
            'nome' => ['required', 'string', 'max:255'],
            'inicio' => ['required', 'date'],
            'fim' => ['required', 'date', 'after_or_equal:inicio'],
            'descricao' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
