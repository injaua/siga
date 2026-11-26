<?php

namespace App\Modules\HumanResources\Services;

use App\Modules\Audit\Services\AuditoriaService;
use App\Modules\HumanResources\Models\Candidatura;
use App\Modules\HumanResources\Models\Funcionario;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Contratação: o candidato aprovado passa a funcionário; preenchidas as vagas, a vaga fecha.
 */
class RecrutamentoService
{
    public function __construct(private readonly AuditoriaService $auditoria) {}

    /**
     * @param  array{cargo?: string|null, departamento?: string|null, tipo_vinculo: string, data_admissao: string, salario_base: float|int|string}  $dados
     *
     * @throws ValidationException
     */
    public function contratar(Candidatura $candidatura, array $dados): Funcionario
    {
        if (in_array($candidatura->estado, ['contratada', 'rejeitada'], true)) {
            throw ValidationException::withMessages(['estado' => __('Esta candidatura já não pode ser contratada.')]);
        }

        return DB::transaction(function () use ($candidatura, $dados) {
            $vaga = $candidatura->vaga;
            $funcionario = Funcionario::query()->create([
                'nome' => $candidatura->nome,
                'contacto' => $candidatura->contacto,
                'email' => $candidatura->email,
                'cargo' => $dados['cargo'] ?? $vaga->cargo,
                'departamento' => $dados['departamento'] ?? null,
                'tipo_vinculo' => $dados['tipo_vinculo'],
                'data_admissao' => $dados['data_admissao'],
                'salario_base' => $dados['salario_base'],
            ]);

            $candidatura->update(['estado' => 'contratada', 'funcionario_id' => $funcionario->id]);

            if ($vaga->candidaturas()->where('estado', 'contratada')->count() >= $vaga->quantidade) {
                $vaga->update(['estado' => 'fechada']);
            }

            $this->auditoria->registar('rh.contratacao', __(':nome contratado(a) como :cargo', ['nome' => $funcionario->nome, 'cargo' => $funcionario->cargo]), $funcionario);

            return $funcionario;
        });
    }
}
