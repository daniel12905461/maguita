<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UsuarioResource;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function registrar(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'correo' => ['required', 'email', 'max:255', 'unique:usuarios,correo'],
            'contrasena' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $usuario = Usuario::create([
            'nombre' => $datos['nombre'],
            'correo' => $datos['correo'],
            'contrasena' => $datos['contrasena'],
            'correo_verificado_en' => now(),
        ]);

        $rolCliente = Rol::where('codigo', 'cliente')->firstOrFail();
        $ahora = now();
        $usuario->roles()->attach($rolCliente->id, [
            'creado_en' => $ahora,
            'actualizado_en' => $ahora,
        ]);

        return response()->json([
            'mensaje' => 'Usuario registrado correctamente.',
            'token_type' => 'Bearer',
            'token' => $usuario->createToken('caserita')->accessToken,
            'usuario' => new UsuarioResource($usuario->load('roles')),
        ], 201);
    }

    public function iniciarSesion(Request $request): JsonResponse
    {
        $credenciales = $request->validate([
            'correo' => ['required', 'email'],
            'contrasena' => ['required', 'string'],
        ]);

        $usuario = Usuario::where('correo', $credenciales['correo'])->first();

        if (! $usuario || ! Hash::check($credenciales['contrasena'], $usuario->contrasena)) {
            throw ValidationException::withMessages([
                'correo' => ['Las credenciales proporcionadas son incorrectas.'],
            ]);
        }

        if (! $usuario->activo) {
            throw ValidationException::withMessages([
                'correo' => ['Este usuario está desactivado.'],
            ]);
        }

        return response()->json([
            'mensaje' => 'Inicio de sesión correcto.',
            'token_type' => 'Bearer',
            'token' => $usuario->createToken('caserita')->accessToken,
            'usuario' => new UsuarioResource($usuario->load('roles')),
        ]);
    }

    public function cerrarSesion(Request $request): JsonResponse
    {
        $request->user()->token()->revoke();

        return response()->json([
            'mensaje' => 'Sesión cerrada correctamente.',
        ]);
    }

    public function yo(Request $request): UsuarioResource
    {
        return new UsuarioResource($request->user()->load('roles'));
    }
}
