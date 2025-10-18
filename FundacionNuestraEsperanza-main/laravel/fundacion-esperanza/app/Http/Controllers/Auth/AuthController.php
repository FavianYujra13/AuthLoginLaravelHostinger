<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Persona;
use App\Models\Rol;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(RegisterRequest $request)
    {
        $data = $request->validated();

        $persona = new Persona();
        $persona->nombre = $data['nombre'];
        $persona->apellido_paterno = $data['apellido_paterno'] ?? null;
        $persona->apellido_materno = $data['apellido_materno'] ?? null;
        $persona->correo_electronico = $data['correo_electronico'];
        $persona->contrasenia = Hash::make($data['password']);
        $persona->ci = $data['ci'] ?? null;
        $persona->activo = 1;
        $persona->save();

        $roles = $data['roles'] ?? ['viewer'];
        $ids = Rol::whereIn('nombre', $roles)->pluck('id_rol');
        if ($ids->isNotEmpty()) {
            $persona->roles()->syncWithoutDetaching($ids->all());
        }

        $token = $persona->createToken('api')->plainTextToken;

        return response()->json([
            'message' => 'Registrado correctamente',
            'data' => [
                'token' => $token,
                'user' => [
                    'id' => $persona->id_persona,
                    'nombre' => $persona->nombre,
                    'correo_electronico' => $persona->correo_electronico,
                    'roles' => $persona->roles()->pluck('nombre'),
                ],
            ],
        ], 201);
    }

    public function login(LoginRequest $request)
    {
        $persona = Persona::where('correo_electronico', $request->correo_electronico)->first();

        if (!$persona || !Hash::check($request->password, $persona->contrasenia)) {
            return response()->json(['message' => 'Credenciales inválidas'], 401);
        }
        if (!$persona->activo) {
            return response()->json(['message' => 'Usuario inactivo'], 403);
        }
        
        $token = $persona->createToken('api')->plainTextToken;

        return response()->json([
            'message' => 'Login exitoso',
            'data' => [
                'token' => $token,
                'user' => [
                    'id' => $persona->id_persona,
                    'nombre' => $persona->nombre,
                    'correo_electronico' => $persona->correo_electronico,
                    'roles' => $persona->roles()->pluck('nombre'),
                ],
            ],
        ]);
    }

    public function me(Request $request)
    {
        $u = $request->user();
        return response()->json([
            'data' => [
                'id' => $u->id_persona,
                'nombre' => $u->nombre,
                'correo_electronico' => $u->correo_electronico,
                'roles' => $u->roles()->pluck('nombre'),
            ],
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Sesión cerrada']);
    }
}
