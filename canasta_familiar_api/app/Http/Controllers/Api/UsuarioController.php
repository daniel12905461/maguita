<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UsuarioResource;
use App\Models\Usuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UsuarioController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $buscar = $request->query('buscar');

        $usuarios = Usuario::query()
            ->when(is_string($buscar) && $buscar !== '', function ($consulta) use ($buscar): void {
                $consulta->where(function ($consulta) use ($buscar): void {
                    $consulta->where('nombre', 'like', "%{$buscar}%")
                        ->orWhere('correo', 'like', "%{$buscar}%");
                });
            })
            ->with('roles')
            ->orderBy('nombre')
            ->paginate((int) $request->query('por_pagina', 15));

        return UsuarioResource::collection($usuarios);
    }

    public function show(Usuario $usuario): UsuarioResource
    {
        return new UsuarioResource($usuario->load('roles'));
    }

    public function update(Request $request, Usuario $usuario): UsuarioResource
    {
        $datos = $request->validate([
            'nombre' => ['sometimes', 'required', 'string', 'max:255'],
            'correo' => ['sometimes', 'required', 'email', 'max:255', "unique:usuarios,correo,{$usuario->id}"],
            'activo' => ['sometimes', 'boolean'],
        ]);

        $usuario->update($datos);

        return new UsuarioResource($usuario->load('roles'));
    }

    public function desactivar(Usuario $usuario): JsonResponse
    {
        $usuario->update(['activo' => false]);

        return response()->json([
            'mensaje' => 'Usuario desactivado correctamente.',
            'usuario' => new UsuarioResource($usuario->load('roles')),
        ]);
    }

    public function asignarRol(Request $request, Usuario $usuario): UsuarioResource
    {
        $datos = $request->validate([
            'rol_id' => ['required', 'exists:roles,id'],
        ]);

        $ahora = now();
        $usuario->roles()->sync([
            $datos['rol_id'] => [
                'creado_en' => $ahora,
                'actualizado_en' => $ahora,
            ],
        ]);

        return new UsuarioResource($usuario->load('roles'));
    }
}
