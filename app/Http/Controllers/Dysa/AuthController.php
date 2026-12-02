<?php

namespace App\Http\Controllers\Dysa;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, true)) {
            return response()->json(['message' => 'Email atau password tidak sesuai.'], 422);
        }

        $request->session()->regenerate();

        return response()->json([
            'message' => 'Berhasil masuk.',
            'user' => $this->formatUser(Auth::user()),
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => User::ROLE_MEMBER,
            'bio' => 'Pendengar DYSA.',
            'accent_theme' => '#FFFFFF',
            'audio_settings' => [
                'crossfade' => 3,
                'eq_preset' => 'Flat',
                'speed' => 1.0,
                'preserve_pitch' => true,
            ],
        ]);

        Auth::login($user, true);
        $request->session()->regenerate();

        return response()->json([
            'message' => 'Akun berhasil dibuat.',
            'user' => $this->formatUser($user),
        ], 201);
    }

    public function demo(Request $request): JsonResponse
    {
        $user = User::firstOrCreate(
            ['email' => 'listener@dysa.local'],
            [
                'name' => 'DYSA Listener',
                'password' => Hash::make('password123'),
                'role' => User::ROLE_MEMBER,
                'bio' => 'Menikmati musik dengan antarmuka Monochrome Smoked Glass.',
                'accent_theme' => '#FFFFFF',
            ],
        );

        Auth::login($user, true);
        $request->session()->regenerate();

        return response()->json([
            'message' => 'Masuk sebagai Akun Demo.',
            'user' => $this->formatUser($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Berhasil keluar.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatUser(?User $user): array
    {
        return [
            'id' => $user?->id,
            'name' => $user?->name ?? 'DYSA Listener',
            'email' => $user?->email,
            'bio' => $user?->bio ?? '',
            'avatar_url' => $user?->avatar_url,
        ];
    }
}
