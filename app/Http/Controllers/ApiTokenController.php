<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Api\V1\AuthController as ApiAuthController;
use App\Models\ApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\PersonalAccessToken;

class ApiTokenController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        // Sementara fitur Token API hanya untuk admin (user id 1).
        $this->middleware(function ($request, $next) {
            abort_unless($request->user() && $request->user()->id == 1, 403);
            return $next($request);
        });
    }

    public function index(Request $request)
    {
        $serviceTokens = Schema::hasTable('api_services')
            ? PersonalAccessToken::where('tokenable_type', ApiService::class)
                ->with('tokenable')
                ->latest()
                ->get()
            : collect();

        return view('api-tokens.index', [
            'tokens' => $request->user()->tokens()->latest()->get(),
            'serviceTokens' => $serviceTokens,
            'serviceReady' => Schema::hasTable('api_services'),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            // Masa berlaku dinamis, paling singkat 90 hari, paling lama 1 tahun.
            'expires_days' => 'nullable|integer|min:90|max:365',
        ]);

        $expiresDays = (int) ($validated['expires_days'] ?? ApiAuthController::TOKEN_TTL_DAYS);
        $expiresAt = Schema::hasColumn('personal_access_tokens', 'expires_at')
            ? now()->addDays($expiresDays)
            : null;

        $token = $request->user()->createToken(
            trim($validated['name']),
            ApiAuthController::ABILITIES,
            $expiresAt
        );
        if ($expiresAt) {
            // Versi Sanctum lama bisa mengabaikan argumen expiry.
            $token->accessToken->forceFill(['expires_at' => $expiresAt])->save();
        }

        return redirect()
            ->route('api-tokens.index')
            ->with('plain_text_token', $token->plainTextToken)
            ->with('status', 'Token API berhasil dibuat. Salin sekarang, token hanya ditampilkan sekali.');
    }

    public function destroy(Request $request, $id)
    {
        $request->user()->tokens()->where('id', $id)->delete();

        return redirect()
            ->route('api-tokens.index')
            ->with('status', 'Token API sudah dicabut.');
    }

    /**
     * Buat token untuk aplikasi/layanan lain (mis. Sepakat).
     * Token terikat ke ApiService, bukan ke user admin, dengan abilities
     * terbatas: verifikasi login pegawai + membaca master pegawai.
     */
    public function storeService(Request $request)
    {
        abort_unless(Schema::hasTable('api_services'), 503, 'Jalankan migrasi dulu.');

        $validated = $request->validate([
            'service_name' => 'required|string|max:100',
            'service_expires_days' => 'nullable|integer|min:90|max:365',
        ]);

        $expiresDays = (int) ($validated['service_expires_days'] ?? ApiAuthController::TOKEN_TTL_DAYS);
        $expiresAt = Schema::hasColumn('personal_access_tokens', 'expires_at')
            ? now()->addDays($expiresDays)
            : null;

        $service = ApiService::firstOrCreate(['name' => trim($validated['service_name'])]);

        $token = $service->createToken($service->name, ApiService::ABILITIES, $expiresAt);
        if ($expiresAt) {
            $token->accessToken->forceFill(['expires_at' => $expiresAt])->save();
        }

        return redirect()
            ->route('api-tokens.index')
            ->with('plain_text_token', $token->plainTextToken)
            ->with('status', 'Token layanan ' . $service->name . ' berhasil dibuat. Salin sekarang, token hanya ditampilkan sekali.');
    }

    public function destroyService(Request $request, $id)
    {
        PersonalAccessToken::where('tokenable_type', ApiService::class)
            ->where('id', $id)
            ->delete();

        return redirect()
            ->route('api-tokens.index')
            ->with('status', 'Token layanan sudah dicabut.');
    }
}
