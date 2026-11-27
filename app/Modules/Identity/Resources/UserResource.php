<?php

namespace App\Modules\Identity\Resources;

use App\Modules\Academic\Services\AmbitoPedagogico;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Resources\EntidadeResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'telefone' => $this->telefone,
            'foto_url' => $this->fotoUrl(),
            'ativo' => $this->ativo,
            'entidade_id' => $this->entidade_id,
            'entidade' => $this->whenLoaded('entidade', fn () => $this->entidade ? new EntidadeResource($this->entidade) : null),
            'nivel' => $this->when($this->isPlataforma() || $this->relationLoaded('entidade'), fn () => $this->nivel()->value),
            'nivel_label' => $this->when($this->isPlataforma() || $this->relationLoaded('entidade'), fn () => $this->nivel()->label()),
            'perfis' => $this->whenLoaded('perfis', fn () => $this->perfis->map(fn ($perfil) => [
                'id' => $perfil->id,
                'slug' => $perfil->slug,
                'nome' => $perfil->nome,
            ])->values()),
            'perfil_label' => $this->whenLoaded('perfis', fn () => $this->perfis->pluck('nome')->join(', ') ?: __('Sem perfil')),
            'permissoes_directas' => $this->whenLoaded('permissoesDirectas', fn () => $this->permissoesDirectas->pluck('chave')->values()),
            // Permissões efectivas: apenas para o próprio utilizador (sessão), usadas no menu.
            'permissoes' => $this->when($request->user()?->is($this->resource) ?? false, fn () => $this->permissoes()),
            // Acesso pedagógico limitado a um ciclo, classe, turma ou disciplina (sem os mapas da escola inteira).
            // Funções pedagógicas com o seu âmbito, para o menu "As minhas funções" (um submenu por função).
            'funcoes_pedagogicas' => $this->when($request->user()?->is($this->resource) ?? false, fn () => collect(app(AmbitoPedagogico::class)->regras($this->resource)['ambitos'])
                ->map(fn (array $ambito) => [
                    'tipo' => $ambito['tipo'], 'funcao' => $ambito['funcao'], 'titulo' => $ambito['titulo'],
                    'classes' => $ambito['classes'] ?? null, 'turma_id' => $ambito['turmas'][0] ?? null,
                    'disciplina_id' => $ambito['disciplina_id'] ?? null, 'dap' => $ambito['dap'] ?? false,
                ])->values()),
            'ambito_pedagogico' => $this->when($request->user()?->is($this->resource) ?? false, fn () => app(AmbitoPedagogico::class)->restritoNaPedagogia($this->resource)),
            'aluno_id' => $this->whenLoaded('aluno', fn () => $this->aluno?->id),
            'professor_id' => $this->whenLoaded('professor', fn () => $this->professor?->id),
            'encarregado_id' => $this->whenLoaded('encarregado', fn () => $this->encarregado?->id),
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
