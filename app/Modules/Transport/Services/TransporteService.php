<?php

namespace App\Modules\Transport\Services;

use App\Modules\Students\Models\Aluno;
use App\Modules\Transport\Models\InscricaoTransporte;
use App\Modules\Transport\Models\Rota;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Inscrições no transporte escolar: um aluno tem uma única rota activa e a rota não excede a
 * lotação da viatura.
 */
class TransporteService
{
    /**
     * @throws ValidationException
     */
    public function inscrever(Rota $rota, Aluno $aluno, ?string $paragem): InscricaoTransporte
    {
        return DB::transaction(function () use ($rota, $aluno, $paragem) {
            $rota = Rota::query()->with('viatura')->lockForUpdate()->findOrFail($rota->id);

            if (InscricaoTransporte::query()->where('aluno_id', $aluno->id)->where('estado', 'activa')->where('rota_id', '!=', $rota->id)->exists()) {
                throw ValidationException::withMessages(['aluno_id' => __('O aluno já está inscrito noutra rota.')]);
            }

            $ocupados = $rota->inscricoes()->where('estado', 'activa')->where('aluno_id', '!=', $aluno->id)->count();

            if ($rota->viatura !== null && $ocupados >= $rota->viatura->lotacao) {
                throw ValidationException::withMessages(['rota_id' => __('A rota está lotada (:lotacao lugares).', ['lotacao' => $rota->viatura->lotacao])]);
            }

            return InscricaoTransporte::query()->updateOrCreate(
                ['rota_id' => $rota->id, 'aluno_id' => $aluno->id],
                ['paragem' => $paragem, 'estado' => 'activa'],
            );
        });
    }
}
