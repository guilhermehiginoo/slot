<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class WithoutEmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    #[TestDox('Cenário: Conta nova entra direto no painel')]
    public function test_new_account_goes_straight_to_the_dashboard(): void
    {
        Notification::fake();

        $this->post(route('register.store'), [
            'name'                  => 'Aluno Novo',
            'email'                 => 'novo@slot.test',
            'password'              => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->get(route('dashboard'))->assertOk();
        Notification::assertNothingSent();
    }

    #[TestDox('Cenário: Nenhuma rota exige e-mail verificado')]
    public function test_unverified_user_can_use_the_app(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get(route('dashboard'))->assertOk();
        $this->actingAs($user)->get(route('appearance.edit'))->assertOk();
    }
}
