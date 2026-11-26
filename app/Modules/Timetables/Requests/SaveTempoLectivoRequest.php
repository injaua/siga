<?php

namespace App\Modules\Timetables\Requests;

use App\Modules\Schools\Support\ContextoEscola;
use App\Modules\Timetables\Enums\Turno;
use App\Modules\Timetables\Models\TempoLectivo;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveTempoLectivoRequest extends FormRequest
{
    /**
     * O acesso é restringido ao administrador pelo middleware da rota.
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
        /** @var TempoLectivo|null $tempo */
        $tempo = $this->route('tempo_lectivo');

        return [
            'turno' => ['required', Rule::enum(Turno::class)],
            'numero' => [
                'required', 'integer', 'between:1,15',
                Rule::unique('tempos_lectivos', 'numero')->where('escola_id', app(ContextoEscola::class)->id())->where('turno', $this->input('turno'))->ignore($tempo),
            ],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fim' => ['required', 'date_format:H:i', 'after:hora_inicio'],
        ];
    }

    /**
     * Os tempos do mesmo turno não se podem sobrepor.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $inicio = TempoLectivo::normalizarHora($this->string('hora_inicio'));
                $fim = TempoLectivo::normalizarHora($this->string('hora_fim'));

                $sobreposto = TempoLectivo::query()
                    ->where('turno', $this->input('turno'))
                    ->where('hora_inicio', '<', $fim)
                    ->where('hora_fim', '>', $inicio)
                    ->when($this->route('tempo_lectivo'), fn ($query, TempoLectivo $tempo) => $query->whereKeyNot($tempo->id))
                    ->first();

                if ($sobreposto) {
                    $validator->errors()->add('hora_inicio', __('Sobrepõe-se ao :numero.º tempo (:inicio–:fim).', [
                        'numero' => $sobreposto->numero,
                        'inicio' => TempoLectivo::formatarHora($sobreposto->hora_inicio),
                        'fim' => TempoLectivo::formatarHora($sobreposto->hora_fim),
                    ]));
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'numero.unique' => __('Já existe um tempo com este número neste turno.'),
            'hora_fim.after' => __('A hora de fim deve ser posterior à hora de início.'),
            'hora_inicio.date_format' => __('Use o formato HH:MM.'),
            'hora_fim.date_format' => __('Use o formato HH:MM.'),
        ];
    }
}
