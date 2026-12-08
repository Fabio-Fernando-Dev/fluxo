<?php

namespace App\Eventos;

/**
 * Uma conta pendente foi recusada e apagada (D66). Sem autor quando a recusa é automática (pendente há mais de 7 dias).
 */
class ContaRecusada extends EventoDeDominio {}
