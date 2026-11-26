<?php

namespace App\Modules\Calendar\Controllers;

use App\Modules\Calendar\Models\Evento;
use App\Modules\Calendar\Requests\SaveEventoRequest;
use App\Modules\Identity\Models\User;
use App\Shared\Controllers\Controller;
use App\Shared\Resources\RegistoResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Agenda escolar: eventos do período, filtrados pelo público a que cada utilizador pertence
 * (quem gere a agenda vê todos).
 */
class EventoController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        return RegistoResource::collection(Evento::query()
            ->with('user:id,name')
            ->when(! $user->temPermissao('agenda.gerir'), fn ($query) => $query->whereIn('publico', $this->publicosDe($user)))
            ->when($request->filled('tipo'), fn ($query) => $query->where('tipo', $request->string('tipo')))
            ->when($request->filled('inicio'), fn ($query) => $query->where(fn ($sub) => $sub
                ->whereDate('inicio', '>=', $request->date('inicio'))
                ->orWhereDate('fim', '>=', $request->date('inicio'))))
            ->when($request->filled('fim'), fn ($query) => $query->whereDate('inicio', '<=', $request->date('fim')))
            ->orderBy('inicio')
            ->limit(500)
            ->get());
    }

    public function store(SaveEventoRequest $request): RegistoResource
    {
        return new RegistoResource(Evento::query()->create([...$request->validated(), 'user_id' => $request->user()->id]));
    }

    public function update(SaveEventoRequest $request, Evento $evento): RegistoResource
    {
        $evento->update($request->validated());

        return new RegistoResource($evento);
    }

    public function destroy(Evento $evento): Response
    {
        $evento->delete();

        return response()->noContent();
    }

    /**
     * @return list<string>
     */
    private function publicosDe(User $user): array
    {
        return array_values(array_filter([
            'todos',
            $user->temPermissao('portal.aluno') ? 'alunos' : null,
            $user->temPermissao('portal.encarregado') ? 'encarregados' : null,
            $user->professor !== null ? 'professores' : null,
            ! $user->isAreaAluno() ? 'funcionarios' : null,
        ]));
    }
}
