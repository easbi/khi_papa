<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    /**
     * Abilities yang diberikan ke token hasil login API.
     * Token tidak pernah diberi akses hapus/ubah atau akses data pegawai lain.
     */
    public const ABILITIES = ['master:read', 'activities:read', 'activities:create'];

    public const TOKEN_TTL_DAYS = 90;

    /**
     * Login API: username + password KHI -> token Sanctum terbatas.
     * Password tidak pernah dicatat ke log.
     */
    public function login(Request $request)
    {
        $validated = $request->validate([
            'username' => 'required|string|max:255',
            'password' => 'required|string',
            'device_name' => 'nullable|string|max:100',
        ]);

        $user = User::where('username', $validated['username'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json(['error' => 'Invalid credentials'], 401);
        }

        $deviceName = trim((string) ($validated['device_name'] ?? '')) ?: 'auth_token';

        // Kolom expires_at baru ada setelah migrasi API v1 dijalankan.
        // Sebelum itu token tetap diterbitkan tanpa expiry per-token
        // supaya urutan deploy (pull dulu, migrasi kemudian) tidak memutus login.
        $expiresAt = Schema::hasColumn('personal_access_tokens', 'expires_at')
            ? now()->addDays(self::TOKEN_TTL_DAYS)
            : null;

        try {
            $newToken = $user->createToken($deviceName, self::ABILITIES, $expiresAt);
            if ($expiresAt) {
                // Versi Sanctum lama bisa mengabaikan argumen expiry.
                $newToken->accessToken->forceFill(['expires_at' => $expiresAt])->save();
            }
            $token = $newToken->plainTextToken;
        } catch (\Exception $e) {
            Log::error('Token creation failed');

            return response()->json([
                'error' => 'Failed to generate token',
            ], 500);
        }

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'abilities' => self::ABILITIES,
            'expires_at' => $expiresAt ? $expiresAt->toIso8601String() : null,
            'user' => [
                'id' => $user->id,
                'name' => $user->fullname,
                'username' => $user->username,
                'email' => $user->email,
                'nip' => $user->nip,
            ],
        ]);
    }

    /**
     * Profil pemilik token.
     */
    public function me(Request $request)
    {
        $user = $request->user();
        $token = $user->currentAccessToken();

        return response()->json([
            'data' => [
                'id' => $user->id,
                'fullname' => $user->fullname,
                'username' => $user->username,
                'email' => $user->email,
                'nip' => $user->nip,
                'organisasi' => $user->organisasi,
                'unit_kerja' => $user->unit_kerja,
                'abilities' => $token instanceof PersonalAccessToken ? $token->abilities : ['*'],
                'token_expires_at' => $token instanceof PersonalAccessToken && $token->expires_at
                    ? $token->expires_at->toIso8601String()
                    : null,
            ],
        ]);
    }

    /**
     * Cabut token yang sedang dipakai.
     */
    public function logout(Request $request)
    {
        $token = $request->user()->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->json(['message' => 'Logged out']);
    }
}
