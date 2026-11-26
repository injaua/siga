<?php

namespace App\Modules\Library\Controllers;

use App\Modules\Identity\Models\User;
use App\Modules\Library\Models\Emprestimo;
use App\Modules\Library\Models\Livro;
use App\Modules\Library\Models\ReservaLivro;
use App\Modules\Library\Requests\SaveLivroRequest;
use App\Modules\Library\Services\BibliotecaService;
use App\Shared\Controllers\Controller;
use App\Shared\Resources\RegistoResource;
use App\Shared\Support\NaEscola;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

/**
 * Biblioteca: catálogo (com os exemplares disponíveis), empréstimos e reservas. Os leitores
 * consultam o catálogo, reservam e vêem os seus empréstimos.
 */
class BibliotecaController extends Controller
{
    public function __construct(private readonly BibliotecaService $biblioteca) {}

    public function livros(Request $request): AnonymousResourceCollection
    {
        $livros = Livro::query()
            ->withCount(['emprestimos as emprestados_count' => fn ($query) => $query->whereNull('devolvido_em'), 'reservas as reservas_count' => fn ($query) => $query->where('estado', 'activa')])
            ->when($request->filled('categoria'), fn ($query) => $query->where('categoria', $request->string('categoria')))
            ->when($request->filled('q'), fn ($query) => $query->where(fn ($sub) => $sub
                ->where('titulo', 'like', '%'.$request->string('q').'%')
                ->orWhere('autor', 'like', '%'.$request->string('q').'%')
                ->orWhere('isbn', 'like', '%'.$request->string('q').'%')))
            ->orderBy('titulo')
            ->paginate($request->integer('per_page', 20));

        $livros->getCollection()->each(fn (Livro $livro) => $livro->setAttribute('disponiveis', max(0, $livro->exemplares - $livro->emprestados_count)));

        return RegistoResource::collection($livros);
    }

    public function criarLivro(SaveLivroRequest $request): RegistoResource
    {
        return new RegistoResource(Livro::query()->create($request->validated()));
    }

    public function actualizarLivro(SaveLivroRequest $request, Livro $livro): RegistoResource
    {
        $livro->update($request->validated());

        return new RegistoResource($livro);
    }

    public function eliminarLivro(Livro $livro): Response
    {
        if ($livro->emprestimos()->exists()) {
            throw ValidationException::withMessages(['livro' => __('O livro tem empréstimos registados e não pode ser eliminado.')]);
        }

        $livro->delete();

        return response()->noContent();
    }

    public function emprestimos(Request $request): AnonymousResourceCollection
    {
        return RegistoResource::collection(Emprestimo::query()
            ->with(['livro:id,titulo,autor', 'leitor:id,name,email'])
            ->when($request->input('estado') === 'em_curso', fn ($query) => $query->whereNull('devolvido_em'))
            ->when($request->input('estado') === 'atrasados', fn ($query) => $query->whereNull('devolvido_em')->whereDate('devolver_ate', '<', today()))
            ->when($request->input('estado') === 'devolvidos', fn ($query) => $query->whereNotNull('devolvido_em'))
            ->when($request->filled('q'), fn ($query) => $query->where(fn ($sub) => $sub
                ->whereHas('livro', fn ($livro) => $livro->where('titulo', 'like', '%'.$request->string('q').'%'))
                ->orWhereHas('leitor', fn ($leitor) => $leitor->where('name', 'like', '%'.$request->string('q').'%'))))
            ->latest('emprestado_em')
            ->latest('id')
            ->paginate($request->integer('per_page', 20)));
    }

    public function emprestar(Request $request): RegistoResource
    {
        $dados = $request->validate([
            'livro_id' => ['required', 'integer', NaEscola::existe('livros')],
            'user_id' => ['required', 'integer', NaEscola::utilizador()],
            'devolver_ate' => ['nullable', 'date', 'after_or_equal:today'],
        ]);

        return new RegistoResource($this->biblioteca->emprestar(
            Livro::query()->findOrFail($dados['livro_id']),
            User::query()->findOrFail($dados['user_id']),
            $dados['devolver_ate'] ?? null,
            $request->user()->id,
        )->load(['livro:id,titulo', 'leitor:id,name']));
    }

    public function devolver(Request $request, Emprestimo $emprestimo): RegistoResource
    {
        return new RegistoResource($this->biblioteca->devolver($emprestimo, $request->input('observacoes')));
    }

    public function reservas(): AnonymousResourceCollection
    {
        return RegistoResource::collection(ReservaLivro::query()->where('estado', 'activa')->with(['livro:id,titulo', 'leitor:id,name'])->oldest('id')->get());
    }

    /**
     * Empréstimos e reservas do próprio leitor.
     */
    public function meus(Request $request): AnonymousResourceCollection
    {
        return RegistoResource::collection(Emprestimo::query()->where('user_id', $request->user()->id)->with('livro:id,titulo,autor')->latest('id')->get())
            ->additional(['reservas' => ReservaLivro::query()->where('user_id', $request->user()->id)->where('estado', 'activa')->with('livro:id,titulo')->get()]);
    }

    public function reservar(Request $request, Livro $livro): RegistoResource
    {
        return new RegistoResource($this->biblioteca->reservar($livro, $request->user()));
    }

    public function cancelarReserva(Request $request, ReservaLivro $reserva): Response
    {
        abort_unless($reserva->user_id === $request->user()->id || $request->user()->temPermissao('biblioteca.gerir'), Response::HTTP_FORBIDDEN);

        $reserva->update(['estado' => 'cancelada']);

        return response()->noContent();
    }
}
