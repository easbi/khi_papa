<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ApiService;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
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
     * Verifikasi login pegawai untuk aplikasi lain (token layanan).
     *
     * Hanya token layanan ber-ability auth:verify. Menerima username
     * atau email + password pegawai, menjawab profil bila benar.
     * Jawaban salah selalu sama persis, tidak membocorkan mana yang
     * salah. Tidak menerbitkan token sesi pegawai dan password tidak
     * pernah dicatat ke log.
     */
    public function verify(Request $request)
    {
        $service = $request->user();

        if (! $service instanceof ApiService || ! $service->tokenCan('auth:verify')) {
            return response()->json([
                'error' => 'Endpoint ini hanya untuk token layanan ber-izin auth:verify',
            ], 403);
        }

        $validated = $request->validate([
            'username' => 'nullable|string|max:255',
            'email' => 'nullable|string|max:255',
            'password' => 'required|string',
        ]);

        $identity = trim((string) ($validated['username'] ?? $validated['email'] ?? ''));
        if ($identity === '') {
            return response()->json([
                'error' => 'Username/email atau password salah',
            ], 401);
        }

        // Batas tambahan per aplikasi + identitas, di atas throttle route,
        // supaya satu akun tidak bisa ditebak password-nya berkali-kali.
        $key = 'auth-verify:' . $service->id . ':' . mb_strtolower($identity);
        if (RateLimiter::tooManyAttempts($key, 10)) {
            return response()->json([
                'error' => 'Terlalu banyak percobaan, coba lagi nanti',
            ], 429);
        }

        $user = User::where('username', $identity)
            ->orWhere('email', $identity)
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            RateLimiter::hit($key, 300);

            return response()->json([
                'error' => 'Username/email atau password salah',
            ], 401);
        }

        RateLimiter::clear($key);

        return response()->json([
            'data' => [
                'id' => $user->id,
                'fullname' => $user->fullname,
                'username' => $user->username,
                'email' => $user->email,
                'nip' => $user->nip,
                'organisasi' => $user->organisasi,
                'unit_kerja' => $user->unit_kerja,
                'no_hp' => Schema::hasColumn('users', 'no_hp') ? $user->no_hp : null,
            ],
        ]);
    }

    /**
     * Profil pemilik token.
     */
    public function me(Request $request)
    {
        $user = $request->user();

        if ($user instanceof ApiService) {
            $token = $user->currentAccessToken();

            return response()->json([
                'data' => [
                    'type' => 'service',
                    'id' => $user->id,
                    'name' => $user->name,
                    'abilities' => $token instanceof PersonalAccessToken ? $token->abilities : [],
                    'token_expires_at' => $token instanceof PersonalAccessToken && $token->expires_at
                        ? $token->expires_at->toIso8601String()
                        : null,
                ],
            ]);
        }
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
