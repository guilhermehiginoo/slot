<?php

namespace Tests\Feature\Accessibility;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\{DataProvider, TestDox};
use Tests\TestCase;

class PortugueseValidationTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string}> */
    public static function locales(): array
    {
        return ['pt_BR' => ['pt_BR'], 'ambiente legado en' => ['en']];
    }

    #[DataProvider('locales')]
    #[TestDox('Cenário: Validação compreensível nas credenciais inválidas')]
    public function test_invalid_credentials_are_explained_in_portuguese(string $locale): void
    {
        app()->setLocale($locale);
        $user = User::factory()->create();

        $this->from(route('login'))->post(route('login.store'), [
            'email'    => $user->email,
            'password' => 'senha-incorreta',
        ])->assertSessionHasErrors(['email' => 'As credenciais informadas não conferem.']);

        $this->assertGuest();
    }

    #[DataProvider('locales')]
    #[TestDox('Cenário: Validação compreensível nas datas e senhas')]
    public function test_validation_names_fields_in_portuguese(string $locale): void
    {
        app()->setLocale($locale);
        $validator = Validator::make([
            'starts_at'             => '2026-12-06T10:00',
            'ends_at'               => '2026-12-06T09:00',
            'capacity'              => 0,
            'password'              => 'senha-segura',
            'password_confirmation' => 'outra-senha',
        ], [
            'ends_at'  => ['date_format:Y-m-d\TH:i', 'after:starts_at'],
            'capacity' => ['integer', 'min:1'],
            'password' => ['confirmed'],
        ]);

        $this->assertSame('O campo data de término deve ser posterior ao campo data de início.', $validator->errors()->first('ends_at'));
        $this->assertSame('O campo capacidade deve ser no mínimo 1.', $validator->errors()->first('capacity'));
        $this->assertSame('A confirmação do campo senha não confere.', $validator->errors()->first('password'));
    }
}
