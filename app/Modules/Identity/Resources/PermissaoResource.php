<?php

namespace App\Modules\Identity\Resources;

use App\Modules\Identity\Models\Permissao;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Permissao
 */
class PermissaoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'chave' => $this->chave,
            'nome' => __($this->nome),
            'descricao' => $this->descricao,
            'modulo' => $this->modulo,
            'niveis' => $this->niveis,
            'sistema' => $this->sistema,
        ];
    }
}
