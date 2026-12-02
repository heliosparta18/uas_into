<?php

namespace App\Http\Controllers\Dysa;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:100'],
            'bio' => ['nullable', 'string', 'max:500'],
            'accent_theme' => ['nullable', 'string', 'max:32'],
            'avatar_url' => ['nullable', 'string'],
            'audio_settings' => ['sometimes', 'array'],
        ]);

        $user = $request->user() ?? User::query()->first();
        if (! $user) {
            return response()->json(['message' => 'User belum tersedia.'], 404);
        }

        $user->update($data);

        return response()->json([
            'message' => 'Profil & pengaturan audio disimpan.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'bio' => $user->bio,
                'avatar_url' => $user->avatar_url,
                'accent_theme' => $user->accent_theme,
                'audio_settings' => $user->audio_settings,
            ],
        ]);
    }
}
