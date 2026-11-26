<?php

namespace App\Modules\Reporting\Controllers;

use App\Modules\Reporting\Services\PainelPorPerfilService;
use App\Modules\Reporting\Services\PainelService;
use App\Modules\Schools\Support\ContextoEscola;
use App\Modules\Students\Support\AlunoRepresentado;
use App\Shared\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Painel inicial: indicadores principais do tipo de utilizador (gestão, professor, aluno, visão da
 * plataforma ou rede), o seu papel e os blocos das áreas a que o seu perfil dá acesso.
 */
class DashboardController extends Controller
{
    public function __construct(
        private readonly PainelService $painel,
        private readonly PainelPorPerfilService $porPerfil,
        private readonly ContextoEscola $contexto,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        [$tipo, $dados] = match (true) {
            ! $this->contexto->definida() => ['jurisdicao', $this->painel->jurisdicao($user)],
            $user->temPermissao('estatisticas.ver') => ['gestao', $this->painel->gestao()],
            $user->professor !== null => ['professor', $this->painel->professor($user)],
            $user->isAreaAluno() => ['aluno', $this->painel->aluno(AlunoRepresentado::doPedido($request))],
            default => ['basico', []],
        };

        // Papel do utilizador e blocos das áreas que gere ou consulta (diferentes em cada perfil).
        return response()->json(['data' => [
            'tipo' => $tipo,
            ...$dados,
            'papel' => $this->porPerfil->papel($user),
            'blocos' => $this->porPerfil->blocos($user, $user->isAreaAluno() ? AlunoRepresentado::doPedido($request) : null),
        ]]);
    }
}
