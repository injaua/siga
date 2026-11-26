<?php

namespace App\Modules\Health\Controllers;

use App\Modules\Audit\Services\AuditoriaService;
use App\Modules\Health\Models\AtendimentoSaude;
use App\Modules\Health\Models\FichaSaude;
use App\Modules\Health\Models\VacinaAluno;
use App\Modules\Students\Models\Aluno;
use App\Modules\Students\Support\AlunoRepresentado;
use App\Shared\Controllers\Controller;
use App\Shared\Resources\RegistoResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Ficha de saúde do aluno (confidencial): só o responsável pela saúde escolar a consulta e edita,
 * e cada consulta fica registada na auditoria. O encarregado vê a ficha do educando.
 */
class FichaSaudeController extends Controller
{
    public function __construct(private readonly AuditoriaService $auditoria) {}

    public function show(Aluno $aluno): JsonResponse
    {
        $this->auditoria->registar('saude.consultada', __('Ficha de saúde de :aluno consultada', ['aluno' => $aluno->user?->name]), $aluno);

        return response()->json(['data' => $this->dados($aluno)]);
    }

    public function update(Request $request, Aluno $aluno): RegistoResource
    {
        $dados = $request->validate([
            'grupo_sanguineo' => ['nullable', 'string', 'max:5'],
            'alergias' => ['nullable', 'string', 'max:3000'],
            'doencas_cronicas' => ['nullable', 'string', 'max:3000'],
            'medicacao' => ['nullable', 'string', 'max:3000'],
            'necessidades_especiais' => ['nullable', 'string', 'max:3000'],
            'contacto_emergencia_nome' => ['nullable', 'string', 'max:255'],
            'contacto_emergencia_telefone' => ['nullable', 'string', 'max:30'],
            'observacoes' => ['nullable', 'string', 'max:3000'],
        ]);

        $ficha = FichaSaude::query()->updateOrCreate(['aluno_id' => $aluno->id], $dados);
        $this->auditoria->registar('saude.actualizada', __('Ficha de saúde de :aluno actualizada', ['aluno' => $aluno->user?->name]), $aluno);

        return new RegistoResource($ficha);
    }

    /**
     * Ficha, vacinas e atendimentos do educando (portal do encarregado e do aluno).
     */
    public function doAluno(Request $request): JsonResponse
    {
        $aluno = AlunoRepresentado::doPedido($request);
        abort_if($aluno === null, 404);

        return response()->json(['data' => $this->dados($aluno)]);
    }

    /**
     * @return array<string, mixed>
     */
    private function dados(Aluno $aluno): array
    {
        return [
            'aluno' => ['id' => $aluno->id, 'nome' => $aluno->user?->name, 'numero_matricula' => $aluno->numero_matricula],
            'ficha' => FichaSaude::query()->where('aluno_id', $aluno->id)->first(),
            'vacinas' => VacinaAluno::query()->where('aluno_id', $aluno->id)->orderByDesc('data')->get(),
            'atendimentos' => AtendimentoSaude::query()->where('aluno_id', $aluno->id)->latest('data_hora')->limit(30)->get(),
        ];
    }
}
