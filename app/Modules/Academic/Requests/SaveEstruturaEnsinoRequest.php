<?php

namespace App\Modules\Academic\Requests;

use App\Modules\Academic\Enums\Ciclo;
use App\Modules\Academic\Enums\NivelEnsino;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveEstruturaEnsinoRequest extends FormRequest
{
    /**
     * O acesso é restringido pelo middleware da rota (escola.configurar).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Cada nível de ensino tem exactamente dois ciclos (I e II), cada um com a sua classe inicial e final.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'niveis' => ['present', 'array', 'max:'.count(NivelEnsino::cases())],
            'niveis.*.nivel' => ['required', 'distinct', Rule::enum(NivelEnsino::class)],
            'niveis.*.ciclos' => ['required', 'array', 'size:'.count(Ciclo::cases())],
            'niveis.*.ciclos.*.ciclo' => ['required', Rule::enum(Ciclo::class)],
            'niveis.*.ciclos.*.classe_inicial' => ['required', 'integer', 'between:1,12'],
            'niveis.*.ciclos.*.classe_final' => ['required', 'integer', 'between:1,12'],
        ];
    }

    /**
     * As classes de um nível de ensino são seguidas: o II Ciclo começa na classe a seguir ao fim do
     * I Ciclo. Os níveis não partilham classes e o primário vem antes do secundário.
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

                $limites = [];

                foreach ($this->input('niveis', []) as $indice => $nivel) {
                    $ciclos = collect($nivel['ciclos'])->keyBy(fn (array $ciclo) => (int) $ciclo['ciclo']);
                    $nomeNivel = NivelEnsino::from($nivel['nivel'])->label();

                    if ($ciclos->count() !== count(Ciclo::cases())) {
                        $validator->errors()->add("niveis.{$indice}.ciclos", __(':nivel tem de ter o I e o II Ciclo.', ['nivel' => $nomeNivel]));

                        continue;
                    }

                    $primeiro = $ciclos[Ciclo::Primeiro->value];
                    $segundo = $ciclos[Ciclo::Segundo->value];

                    if ($ciclos->contains(fn (array $ciclo) => (int) $ciclo['classe_final'] < (int) $ciclo['classe_inicial'])) {
                        $validator->errors()->add("niveis.{$indice}.ciclos", __('Em :nivel, a classe final de cada ciclo não pode ser anterior à inicial.', ['nivel' => $nomeNivel]));

                        continue;
                    }

                    if ((int) $segundo['classe_inicial'] !== (int) $primeiro['classe_final'] + 1) {
                        $validator->errors()->add("niveis.{$indice}.ciclos", __('O II Ciclo de :nivel deve começar na classe a seguir ao fim do I Ciclo (:classe.ª).', [
                            'nivel' => $nomeNivel,
                            'classe' => (int) $primeiro['classe_final'] + 1,
                        ]));
                    }

                    $limites[$nivel['nivel']] = [(int) $primeiro['classe_inicial'], (int) $segundo['classe_final']];
                }

                $primario = $limites[NivelEnsino::Primario->value] ?? null;
                $secundario = $limites[NivelEnsino::Secundario->value] ?? null;

                if ($primario && $secundario && $primario[1] >= $secundario[0]) {
                    $validator->errors()->add('niveis', __('As classes do Ensino Primário têm de terminar antes de começar o Ensino Secundário.'));
                }
            },
        ];
    }
}
