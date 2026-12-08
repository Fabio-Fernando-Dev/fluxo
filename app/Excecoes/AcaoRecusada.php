<?php

namespace App\Excecoes;

use RuntimeException;

/**
 * Uma ação recusada por uma regra de negócio (ex.: desativar o Administrador).
 *
 * A mensagem é uma chave de tradução em pt-BR (D19). Nas requisições web, vira
 * um aviso de erro na tela (ver bootstrap/app.php).
 */
class AcaoRecusada extends RuntimeException {}
