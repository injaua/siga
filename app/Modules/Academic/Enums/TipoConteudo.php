<?php

namespace App\Modules\Academic\Enums;

enum TipoConteudo: string
{
    case Texto = 'texto';
    case Video = 'video';
    case Link = 'link';
}
