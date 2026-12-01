<?php

namespace App\Http\Controllers\Api;

use App\Models\Servicio;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController
{
    public function index()
    {
        return User::withCount('reservaciones')->latest()->paginate(20);
    }

    public function show(User $user)
    {
        return $user->loadCount('reservaciones');
    }

    public function store(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|max:100', 'email' => 'required|email|max:255|unique:users', 'password' => 'required|string|min:8|max:100', 'role' => 'required|in:admin,usuario']);

        return response()->json(User::create($d), 201);
    }

    public function update(Request $r, User $user)
    {
        $d = $r->validate(['name' => 'sometimes|required|string|max:100', 'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)], 'role' => 'sometimes|required|in:admin,usuario', 'suspended_until' => 'nullable|date|after:now', 'suspended_indefinitely' => 'sometimes|boolean', 'suspension_reason' => 'nullable|string|max:255']);
        abort_if($user->id === $r->user()->id && (($d['role'] ?? 'admin') !== 'admin' || ($d['suspended_indefinitely'] ?? false) || ! empty($d['suspended_until'])), 422, 'No puedes quitarte el acceso administrativo.');
        $user->update($d);
        if ($user->isSuspended()) {
            $user->tokens()->delete();
        }

        return $user;
    }

    public function destroy(Request $r, User $user)
    {
        abort_if($user->id === $r->user()->id, 422, 'No puedes eliminar tu propia cuenta.');
        abort_if($user->reservaciones()->withTrashed()->exists() || Servicio::where('usuario_id', $user->id)->exists(), 422, 'La cuenta tiene historial asociado. Suspéndela para conservar los registros.');
        $user->tokens()->delete();
        $user->delete();

        return response()->noContent();
    }
}
