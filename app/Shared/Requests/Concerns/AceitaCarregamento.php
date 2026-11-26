<?php

namespace App\Shared\Requests\Concerns;

use App\Shared\Services\CarregamentoService;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Pedidos que recebem um ficheiro enviado em partes: o campo "{campo}_carregamento" (o
 * identificador do carregamento) é trocado pelo ficheiro completo antes da validação, para que as
 * regras do campo (file, mimes, max…) se apliquem como num envio normal.
 *
 * @mixin FormRequest
 */
trait AceitaCarregamento
{
    /**
     * @param  bool  $apagarNoFim  apaga o carregamento no fim do pedido (quando o ficheiro fica guardado)
     */
    protected function usarCarregamento(string $campo = 'ficheiro', bool $apagarNoFim = true): void
    {
        $id = $this->input("{$campo}_carregamento");

        if (! is_string($id) || $id === '' || $this->hasFile($campo)) {
            return;
        }

        $carregamentos = app(CarregamentoService::class);
        $this->files->set($campo, $carregamentos->ficheiro($this->user(), $id, $campo));
        $this->convertedFiles = null;

        if ($apagarNoFim) {
            app()->terminating(fn () => $carregamentos->apagar($id));
        }
    }
}
