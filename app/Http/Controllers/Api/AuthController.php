<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController
{
    private function session(User $user)
    {
        return response()->json(['user' => $user, 'token' => $user->createToken('web', ['*'], now()->addDays(7))->plainTextToken]);
    }

    public function register(Request $r)
    {
        $data = $r->validate(['name' => 'required|string|max:100', 'email' => 'required|email|max:255|unique:users', 'password' => 'required|string|min:8|max:100|confirmed']);

        return $this->session(User::create($data + ['role' => 'usuario']));
    }

    public function login(Request $r)
    {
        $data = $r->validate(['email' => 'required|email', 'password' => 'required|string']);
        $user = User::where('email', $data['email'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => 'El correo o la contraseña son incorrectos.']);
        }
        abort_if($user->isSuspended(), 403, 'Tu cuenta está suspendida.');

        return $this->session($user);
    }

    public function logout(Request $r)
    {
        $r->user()->currentAccessToken()?->delete();

        return response()->noContent();
    }

    public function me(Request $r)
    {
        return $r->user();
    }

    public function updateMe(Request $r)
    {
        $data = $r->validate(['name' => 'sometimes|required|string|max:100', 'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users')->ignore($r->user()->id)], 'password' => 'sometimes|required|string|min:8|max:100|confirmed', 'current_password' => 'required_with:password|current_password:sanctum']);
        unset($data['current_password'], $data['password_confirmation']);
        $r->user()->update($data);

        return $r->user()->fresh();
    }
}
