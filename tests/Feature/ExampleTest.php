<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_leva_ao_login_ou_ao_inicio()
    {
        $this->get(route('home'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertRedirect(route('inicio'));
    }
}
