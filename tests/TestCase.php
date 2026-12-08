<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    /**
     * O cliente de testes manda "Accept-Language: en" por padrão; o idioma
     * principal do sistema é o pt-BR (D11).
     *
     * @var array<string, string>
     */
    protected $defaultHeaders = ['Accept-Language' => 'pt-BR'];

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
