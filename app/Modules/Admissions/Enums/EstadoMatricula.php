<?php

namespace App\Modules\Admissions\Enums;

enum EstadoMatricula: string
{
    case Activa = 'activa';
    case Transferida = 'transferida';
    case Desistente = 'desistente';
    case Anulada = 'anulada';
}
