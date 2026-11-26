<?php

namespace App\Modules\DistanceLearning\Requests;

use App\Modules\DistanceLearning\Models\TutoriaCaa;
use App\Shared\Support\NaEscola;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Criação e edição: sessão de tutoria ou encontro de orientação do CAA, divulgada aos alunos da classe.
 */
class SaveTutoriaCaaRequest extends FormRequest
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
            'disciplina_id' => ['nullable', 'integer', NaEscola::existe('disciplinas')],
            'classe' => ['nullable', 'integer', 'between:1,12'],
            'tipo' => ['required', Rule::in(TutoriaCaa::TIPOS)],
            'tema' => ['required', 'string', 'max:255'],
            'data' => ['required', 'date'],
            'hora_inicio' => ['nullable', 'date_format:H:i,H:i:s'],
            'hora_fim' => ['nullable', 'date_format:H:i,H:i:s'],
            'local' => ['nullable', 'string', 'max:255'],
            'tutor' => ['nullable', 'string', 'max:255'],
            'observacoes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
