<?php

namespace App\Modules\Boarding\Controllers;

use App\Modules\Boarding\Models\Alojamento;
use App\Modules\Boarding\Models\Quarto;
use App\Modules\Boarding\Models\SaidaInternato;
use App\Modules\Boarding\Models\SupervisaoInternato;
use App\Modules\Students\Models\Aluno;
use App\Shared\Controllers\Controller;
use App\Shared\Resources\RegistoResource;
use App\Shared\Support\NaEscola;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

/**
 * Internato: alunos internos e os seus quartos (respeitando a capacidade e o sexo do quarto),
 * saídas autorizadas e regressos, e o resumo diário.
 */
class InternatoController extends Controller
{
    public function resumo(): JsonResponse
    {
        $quartos = Quarto::query()->where('activo', true)->withCount(['alojamentos as ocupados' => fn ($q) => $q->where('estado', 'activo')])->get();

        return response()->json(['data' => [
            'internos' => Alojamento::query()->where('estado', 'activo')->count(),
            'capacidade' => (int) $quartos->sum('capacidade'),
            'lugares_livres' => (int) $quartos->sum(fn (Quarto $q) => max(0, $q->capacidade - $q->ocupados)),
            'fora' => SaidaInternato::query()->whereNull('regresso_em')->count(),
            'regressos_atrasados' => SaidaInternato::query()->whereNull('regresso_em')->where('regresso_previsto', '<', now())->count(),
            'supervisoes_com_problema' => SupervisaoInternato::query()->where('estado', 'problema')->whereDate('data', '>=', today()->subDays(7))->count(),
        ]]);
    }

    public function alojamentos(Request $request): AnonymousResourceCollection
    {
        $query = Alojamento::query()
            ->with(['aluno.user:id,name', 'aluno.matriculaActual.turma:id,nome', 'quarto:id,nome,bloco'])
            ->when($request->filled('quarto_id'), fn ($q) => $q->where('quarto_id', $request->integer('quarto_id')))
            ->where('estado', $request->input('estado', 'activo'))
            ->when($request->filled('q'), fn ($q) => $q->whereHas('aluno.user', fn ($u) => $u->where('name', 'like', '%'.$request->string('q').'%')))
            ->latest('data_entrada');

        return RegistoResource::collection($this->paginar($query, $request));
    }

    public function alojar(Request $request): RegistoResource
    {
        $dados = $request->validate([
            'aluno_id' => ['required', 'integer', NaEscola::existe('alunos')],
            'quarto_id' => ['required', 'integer', NaEscola::existe('quartos_internato')],
            'cama' => ['nullable', 'string', 'max:20'],
            'data_entrada' => ['required', 'date'],
            'observacoes' => ['nullable', 'string', 'max:255'],
        ]);
        $quarto = Quarto::query()->withCount(['alojamentos as ocupados' => fn ($q) => $q->where('estado', 'activo')])->findOrFail($dados['quarto_id']);
        $aluno = Aluno::query()->findOrFail($dados['aluno_id']);

        if (Alojamento::query()->where('aluno_id', $aluno->id)->where('estado', 'activo')->exists()) {
            throw ValidationException::withMessages(['aluno_id' => __('O aluno já está alojado no internato.')]);
        }
        if (! $quarto->activo || $quarto->ocupados >= $quarto->capacidade) {
            throw ValidationException::withMessages(['quarto_id' => __('O quarto :quarto está cheio ou inactivo (:n lugares).', ['quarto' => $quarto->nome, 'n' => $quarto->capacidade])]);
        }
        if ($quarto->sexo && $aluno->sexo && $quarto->sexo !== $aluno->sexo) {
            throw ValidationException::withMessages(['quarto_id' => __('O quarto :quarto é reservado a alunos do outro sexo.', ['quarto' => $quarto->nome])]);
        }

        return new RegistoResource(Alojamento::query()->create([...$dados, 'estado' => 'activo'])->load(['aluno.user:id,name', 'quarto:id,nome']));
    }

    /**
     * Fim do alojamento (o aluno deixa o internato).
     */
    public function terminar(Request $request, Alojamento $alojamento): RegistoResource
    {
        $dados = $request->validate(['data_saida' => ['required', 'date', 'after_or_equal:'.$alojamento->data_entrada->toDateString()], 'observacoes' => ['nullable', 'string', 'max:255']]);
        $alojamento->update([...$dados, 'estado' => 'terminado']);

        return new RegistoResource($alojamento);
    }

    public function saidas(Request $request): AnonymousResourceCollection
    {
        $query = SaidaInternato::query()
            ->with(['aluno.user:id,name', 'user:id,name'])
            ->when($request->boolean('fora'), fn ($q) => $q->whereNull('regresso_em'))
            ->latest('saida_em');

        return RegistoResource::collection($this->paginar($query, $request));
    }

    public function registarSaida(Request $request): RegistoResource
    {
        $dados = $request->validate([
            'aluno_id' => ['required', 'integer', NaEscola::existe('alunos')],
            'saida_em' => ['required', 'date'],
            'regresso_previsto' => ['nullable', 'date', 'after:saida_em'],
            'motivo' => ['required', 'string', 'max:255'],
            'autorizado_por' => ['required', 'string', 'max:255'],
            'acompanhante' => ['nullable', 'string', 'max:255'],
        ]);

        if (! Alojamento::query()->where('aluno_id', $dados['aluno_id'])->where('estado', 'activo')->exists()) {
            throw ValidationException::withMessages(['aluno_id' => __('O aluno não está alojado no internato.')]);
        }
        if (SaidaInternato::query()->where('aluno_id', $dados['aluno_id'])->whereNull('regresso_em')->exists()) {
            throw ValidationException::withMessages(['aluno_id' => __('O aluno já está fora do internato.')]);
        }

        return new RegistoResource(SaidaInternato::query()->create([...$dados, 'user_id' => $request->user()->id])->load('aluno.user:id,name'));
    }

    public function registarRegresso(Request $request, SaidaInternato $saida): RegistoResource
    {
        if ($saida->regresso_em) {
            throw ValidationException::withMessages(['regresso_em' => __('O regresso já foi registado.')]);
        }

        $saida->update(['regresso_em' => $request->date('regresso_em') ?? now()]);

        return new RegistoResource($saida);
    }
}
