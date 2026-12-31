<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class AdminSettingController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        // Pengaturan Admin khusus admin (user id 1), sama seperti Token API.
        $this->middleware(function ($request, $next) {
            abort_unless($request->user() && $request->user()->id == 1, 403);
            return $next($request);
        });
    }

    public function index()
    {
        return view('admin-settings.index', [
            'mode' => AppSetting::modePendaftaranTahunBerikutnya(),
            'terbuka' => AppSetting::pendaftaranTahunBerikutnyaTerbuka(),
            'tahunBerjalan' => (int) date('Y'),
            'tabelSiap' => Schema::hasTable('app_settings'),
        ]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'pendaftaran_tahun_berikutnya' => 'required|in:selalu,desember,tutup',
        ]);

        if (! Schema::hasTable('app_settings')) {
            return back()->with('error', 'Tabel pengaturan belum ada. Jalankan migrasi dulu di server.');
        }

        AppSetting::setValue(
            AppSetting::KEY_PENDAFTARAN_TAHUN_BERIKUTNYA,
            $request->pendaftaran_tahun_berikutnya
        );

        return redirect()->route('admin-settings.index')
            ->with('status', 'Pengaturan pendaftaran tim kerja tahun berikutnya tersimpan.');
    }
}
