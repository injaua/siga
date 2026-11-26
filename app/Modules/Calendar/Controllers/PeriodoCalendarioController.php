<?php

namespace App\Modules\Calendar\Controllers;

use App\Modules\Calendar\Models\PeriodoCalendario;
use App\Modules\Calendar\Requests\SavePeriodoCalendarioRequest;
use App\Shared\Controllers\RecursoController;
use App\Shared\Resources\RegistoResource;
use Illuminate\Http\Response;

/**
 * Período do calendário escolar oficial: trimestres, interrupções lectivas, feriados, épocas de exames e de matrículas.
 *
 * @extends RecursoController<PeriodoCalendario>
 */
class PeriodoCalendarioController extends RecursoController
{
    protected array $pesquisaveis = ['nome'];

    protected array $filtraveis = ['ano_lectivo_id', 'tipo'];

    protected array $relacoes = [];

    protected string $ordenarPor = 'inicio';

    protected string $direccao = 'asc';

    protected function modelo(): string
    {
        return PeriodoCalendario::class;
    }

    public function store(SavePeriodoCalendarioRequest $request): RegistoResource
    {
        return $this->resposta($this->criar($request->validated()));
    }

    public function update(SavePeriodoCalendarioRequest $request, PeriodoCalendario $periodo): RegistoResource
    {
        return $this->resposta($this->alterar($periodo, $request->validated()));
    }

    public function destroy(PeriodoCalendario $periodo): Response
    {
        return $this->remover($periodo);
    }
}
