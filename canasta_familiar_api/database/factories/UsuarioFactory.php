<?php

namespace Database\Factories;

use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** @extends Factory<Usuario> */
class UsuarioFactory extends Factory
{
    protected $model = Usuario::class;

    protected static ?string $contrasena;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'nombre' => fake()->name(),
            'correo' => fake()->unique()->safeEmail(),
            'correo_verificado_en' => now(),
            'contrasena' => static::$contrasena ??= Hash::make('password'),
            'token_recordar' => Str::random(10),
            'activo' => true,
        ];
    }

    public function conRol(string $codigo): static
    {
        return $this->afterCreating(function (Usuario $usuario) use ($codigo): void {
            $rol = Rol::where('codigo', $codigo)->firstOrFail();
            $usuario->roles()->syncWithoutDetaching([$rol->id]);
        });
    }

    public function sinVerificar(): static
    {
        return $this->state(fn (array $attributes): array => [
            'correo_verificado_en' => null,
        ]);
    }
}
