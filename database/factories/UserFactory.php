<?php

namespace Database\Factories;

use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * @var class-string<User>
     */
    protected $model = User::class;

    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'entidade_id' => fn () => EntidadeFactory::escolaPadrao()->id,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'ativo' => true,
        ];
    }

    /**
     * Atribui um perfil do sistema (catálogo sincronizado pelo AcessosSeeder).
     */
    public function comPerfil(string $slug): static
    {
        return $this->afterCreating(function (User $user) use ($slug) {
            $user->perfis()->attach(Perfil::doSistema($slug) ?? throw new RuntimeException("Perfil {$slug} inexistente."));
        });
    }

    /**
     * Administrador: conta da plataforma (sem entidade), que regista e configura as escolas
     * e as redes de escolas.
     */
    public function admin(): static
    {
        return $this->plataforma()->comPerfil(Perfil::ADMINISTRADOR);
    }

    /**
     * Administrador da escola (gestão completa da escola).
     */
    public function adminEscola(): static
    {
        return $this->comPerfil('escola_admin');
    }

    public function secretaria(): static
    {
        return $this->comPerfil('chefe_secretaria');
    }

    /**
     * Conta da plataforma: sem entidade (âmbito sobre todas as escolas e redes).
     */
    public function plataforma(): static
    {
        return $this->state(fn (array $attributes) => ['entidade_id' => null]);
    }

    public function inactivo(): static
    {
        return $this->state(fn (array $attributes) => ['ativo' => false]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
