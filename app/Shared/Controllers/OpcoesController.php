<?php

namespace App\Shared\Controllers;

use App\Modules\Academic\Enums\TipoConteudo;
use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Services\EstruturaEnsinoService;
use App\Modules\Admissions\Enums\EstadoMatricula;
use App\Modules\Attendance\Enums\EstadoPresenca;
use App\Modules\Branding\Services\IdentidadeVisualService;
use App\Modules\Grades\Enums\TipoNota;
use App\Modules\Identity\Support\CatalogoAcessos;
use App\Modules\Organizations\Enums\NivelOrganizacional;
use App\Modules\Organizations\Models\Entidade;
use App\Modules\Schools\Models\Configuracao;
use App\Modules\Schools\Support\ContextoEscola;
use App\Modules\Timetables\Enums\DiaSemana;
use App\Modules\Timetables\Enums\Turno;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Valores de referência usados pelos formulários do frontend.
 */
class OpcoesController extends Controller
{
    public function __invoke(Request $request, ContextoEscola $contexto, IdentidadeVisualService $identidades, EstruturaEnsinoService $ensino): JsonResponse
    {
        $user = $request->user();
        $escola = $contexto->escola();
        $config = $escola ? Configuracao::todas() : Configuracao::PADROES;
        $ano = $escola ? AnoLectivo::corrente() : null;
        $jurisdicao = $user->jurisdicao();

        return response()->json(['data' => [
            'escola' => $escola?->nome ?? $user->entidade?->nome ?? config('app.name'),
            // Identidade visual do nível do utilizador (escola → rede → plataforma).
            'identidade' => $identidades->efectiva($user->entidade),
            'escola_actual' => $escola ? ['id' => $escola->id, 'nome' => $escola->nome, 'codigo' => $escola->codigo] : null,
            // Escolas que a plataforma ou uma rede pode seleccionar para consultar e configurar.
            'escolas' => $user->entidade?->isEscola() ? [] : Entidade::query()->escolas()
                ->when($jurisdicao !== null, fn ($query) => $query->whereIn('id', $jurisdicao))
                ->orderBy('nome')
                ->get(['id', 'nome', 'codigo'])
                ->map(fn (Entidade $entidade) => ['id' => $entidade->id, 'nome' => $entidade->nome, 'codigo' => $entidade->codigo]),
            'niveis' => array_map(fn (NivelOrganizacional $nivel) => ['value' => $nivel->value, 'label' => $nivel->label()], NivelOrganizacional::cases()),
            // Níveis em que o utilizador pode criar perfis, e entidades (escolas e redes) que pode registar.
            'niveis_geridos' => array_map(fn (NivelOrganizacional $nivel) => ['value' => $nivel->value, 'label' => $nivel->label()], $user->nivel()->abrangidos()),
            'niveis_subordinados' => array_map(fn (NivelOrganizacional $nivel) => ['value' => $nivel->value, 'label' => $nivel->label()], $user->nivel()->criaveis()),
            'modulos_permissoes' => collect(CatalogoAcessos::MODULOS)->map(fn (string $nome, string $modulo) => ['value' => $modulo, 'label' => __($nome)])->values(),
            'trimestre_actual' => (int) $config['trimestre_actual'],
            'ano_lectivo' => $ano ? ['id' => $ano->id, 'ano' => $ano->ano] : null,
            // Níveis de ensino da escola, com os ciclos e as classes (vazio = todas as classes).
            'ensino' => $ensino->paraApresentar(),
            'tipos_nota' => array_map(fn (TipoNota $tipo) => ['value' => $tipo->value, 'label' => $tipo->label()], TipoNota::lancaveis()),
            'estados_presenca' => array_map(fn (EstadoPresenca $estado) => ['value' => $estado->value, 'label' => $estado->label()], EstadoPresenca::cases()),
            'estados_matricula' => array_map(fn (EstadoMatricula $estado) => ['value' => $estado->value, 'label' => ucfirst($estado->value)], EstadoMatricula::cases()),
            'turnos' => array_map(fn (Turno $turno) => ['value' => $turno->value, 'label' => $turno->value], Turno::cases()),
            'dias_semana' => array_map(fn (DiaSemana $dia) => ['value' => $dia->value, 'label' => $dia->label(), 'abreviatura' => $dia->abreviatura()], DiaSemana::cases()),
            'carga_lectiva_obrigatoria' => (int) $config['carga_lectiva_obrigatoria'],
            'tipos_conteudo' => array_map(fn (TipoConteudo $tipo) => ['value' => $tipo->value, 'label' => ucfirst($tipo->value)], TipoConteudo::cases()),
        ]]);
    }
}
