<?php

namespace App\Http\Controllers\Dysa;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_if($user === null, 401, 'Silakan masuk terlebih dahulu.');

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:100'],
            'bio' => ['nullable', 'string', 'max:500'],
            'accent_theme' => ['nullable', 'string', 'max:32'],
            'avatar_url' => ['nullable', 'url:http,https', 'max:500'],
            'audio_settings' => ['sometimes', 'array'],
        ]);

        $user->update($data);

        $formatted = [
            'id' => $user->id,
            'name' => $user->name,
            'bio' => $user->bio,
            'avatar_url' => $user->avatar_url,
            'accent_theme' => $user->accent_theme,
            'audio_settings' => $user->audio_settings,
        ];

        return response()->json([
            'status' => 'ok',
            'message' => 'Profil & pengaturan audio disimpan.',
            'user' => $formatted,
            'profile' => $formatted,
        ]);
    }
}
