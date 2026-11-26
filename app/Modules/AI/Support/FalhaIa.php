<?php

namespace App\Modules\AI\Support;

use RuntimeException;

/**
 * Falha ao obter resposta do provedor de IA (configuração, rede, limite ou recusa).
 */
class FalhaIa extends RuntimeException {}
