<?php

namespace App\Models;

use Database\Factories\UsuarioFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\HasApiTokens;

class Usuario extends Authenticatable
{
    /** @use HasFactory<UsuarioFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'usuarios';

    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = 'actualizado_en';

    protected $fillable = [
        'nombre',
        'correo',
        'contrasena',
        'correo_verificado_en',
        'token_recordar',
        'activo',
    ];

    protected $hidden = [
        'contrasena',
        'token_recordar',
    ];

    protected function casts(): array
    {
        return [
            'correo_verificado_en' => 'datetime',
            'contrasena' => 'hashed',
            'activo' => 'boolean',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Rol::class, 'usuario_rol', 'usuario_id', 'rol_id');
    }

    public function tieneRol(string $codigo): bool
    {
        return $this->roles->contains('codigo', $codigo);
    }

    public function esAdministrador(): bool
    {
        return $this->tieneRol('administrador');
    }

    public function codigosRoles(): array
    {
        return $this->roles->pluck('codigo')->all();
    }

    public function getAuthPasswordName(): string
    {
        return 'contrasena';
    }

    public function getAuthPassword(): string
    {
        return $this->contrasena;
    }

    public function getEmailForPasswordReset(): string
    {
        return $this->correo;
    }

    public function getRememberToken(): ?string
    {
        return $this->token_recordar;
    }

    public function setRememberToken($value): void
    {
        $this->token_recordar = $value;
    }

    public function getRememberTokenName(): string
    {
        return 'token_recordar';
    }
}
