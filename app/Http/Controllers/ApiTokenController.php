<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Api\V1\AuthController as ApiAuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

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
        return view('api-tokens.index', [
            'tokens' => $request->user()->tokens()->latest()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            // Masa berlaku dinamis, paling singkat 90 hari, paling lama 5 tahun.
            'expires_days' => 'nullable|integer|min:90|max:1825',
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
}
