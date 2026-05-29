<?php

namespace App\Http\Controllers;

use App\Models\InvitationCode;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function session(Request $request): array
    {
        return [
            'user' => $request->user(),
            'csrf_token' => csrf_token(),
        ];
    }

    public function register(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'invitation_code' => ['required', 'string'],
        ]);

        $user = DB::transaction(function () use ($validated) {
            $code = InvitationCode::query()
                ->where('code', $validated['invitation_code'])
                ->lockForUpdate()
                ->first();

            if (! $code || ! $code->canBeUsed()) {
                throw ValidationException::withMessages(['invitation_code' => '邀请码无效或已被使用。']);
            }

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => 'writer',
            ]);

            $code->update([
                'used_by' => $user->id,
                'used_at' => now(),
            ]);

            return $user;
        });

        Auth::login($user);

        return [
            'user' => $user,
            'csrf_token' => csrf_token(),
        ];
    }

    public function login(Request $request): array
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, true)) {
            throw ValidationException::withMessages(['email' => '账号或密码不正确。']);
        }

        $request->session()->regenerate();

        return [
            'user' => $request->user(),
            'csrf_token' => csrf_token(),
        ];
    }

    public function logout(Request $request): array
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return [
            'ok' => true,
            'csrf_token' => csrf_token(),
        ];
    }
}
