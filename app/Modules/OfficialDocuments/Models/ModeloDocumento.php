<?php

namespace App\Modules\OfficialDocuments\Models;

use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Modelo de um documento oficial da escola (declaração, certificado, boletim, guia), com marcadores substituídos na emissão.
 */
#[Table('modelos_documento')]
#[Fillable(['tipo', 'titulo', 'corpo', 'rodape', 'activo'])]
class ModeloDocumento extends Model
{
    use PertenceAEscola;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }
}
