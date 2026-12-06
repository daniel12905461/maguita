<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\RolResource;
use App\Models\Rol;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class RolController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return RolResource::collection(Rol::orderBy('nombre')->get());
    }

    public function store(Request $request): RolResource
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'codigo' => ['required', 'string', 'max:255', 'unique:roles,codigo'],
        ]);

        return new RolResource(Rol::create($datos));
    }

    public function update(Request $request, Rol $rol): RolResource
    {
        $datos = $request->validate([
            'nombre' => ['sometimes', 'required', 'string', 'max:255'],
            'codigo' => ['sometimes', 'required', 'string', 'max:255', "unique:roles,codigo,{$rol->id}"],
        ]);

        $rol->update($datos);

        return new RolResource($rol);
    }
}
