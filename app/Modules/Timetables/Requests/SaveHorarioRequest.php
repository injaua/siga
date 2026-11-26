<?php

namespace App\Modules\Timetables\Requests;

use App\Modules\Academic\Models\Turma;
use App\Modules\Schools\Support\ContextoEscola;
use App\Modules\Timetables\Enums\DiaSemana;
use App\Modules\Timetables\Models\Horario;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveHorarioRequest extends FormRequest
{
    /**
     * O acesso é restringido à gestão (admin/secretaria) pelo middleware da rota.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Ao mover uma célula existente a disciplina mantém-se; muda-se o dia, o tempo ou a sala.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Horario|null $horario */
        $horario = $this->route('horario');
        $obrigatorio = $horario ? 'sometimes' : 'required';

        return [
            'turma_disciplina_id' => [$horario ? 'prohibited' : 'required', 'integer', Rule::exists('turma_disciplinas', 'id')->where(fn ($query) => $query->whereIn('turma_id', Turma::query()->select('id')))],
            'dia_semana' => [$obrigatorio, 'integer', Rule::enum(DiaSemana::class)],
            'tempo_lectivo_id' => [$obrigatorio, 'integer', Rule::exists('tempos_lectivos', 'id')->where('escola_id', app(ContextoEscola::class)->id())],
            'sala' => ['nullable', 'string', 'max:30'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'turma_disciplina_id.prohibited' => __('Para mudar a disciplina, retire este tempo e adicione outro.'),
            'dia_semana.enum' => __('Escolha um dia de segunda a sábado.'),
        ];
    }
}
