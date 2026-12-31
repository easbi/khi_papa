<?php

namespace App\Http\Controllers;

use App\Helpers\HariLibur;
use App\Models\AppSetting;
use App\Models\Holiday;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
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
            'hariLibur' => Schema::hasTable('holidays')
                ? Holiday::orderBy('tanggal')->get()
                : collect(),
            'tabelLiburSiap' => Schema::hasTable('holidays'),
            'pratinjauImpor' => session('pratinjau_impor_libur'),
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

    /** Tambah hari libur: satu tanggal, atau banyak sekaligus per baris. */
    public function storeHoliday(Request $request)
    {
        if (! Schema::hasTable('holidays')) {
            return back()->with('error', 'Tabel hari libur belum ada. Jalankan migrasi dulu di server.');
        }

        $request->validate([
            'tanggal' => 'nullable|date',
            'nama' => 'nullable|string|max:255|required_with:tanggal',
            'daftar' => 'nullable|string|max:20000',
        ]);

        $baris = [];
        if ($request->filled('tanggal')) {
            $baris[] = [date('Y-m-d', strtotime($request->tanggal)), trim($request->nama)];
        }
        foreach (preg_split('/\r\n|\r|\n/', (string) $request->daftar) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            // Format per baris: 2027-01-01 Tahun Baru Masehi
            if (! preg_match('/^(\d{4}-\d{1,2}-\d{1,2})\s+(.+)$/', $line, $m)) {
                return back()->withInput()->with('error',
                    "Baris tidak dikenali: \"{$line}\". Formatnya: 2027-01-01 Nama Hari Libur");
            }
            $baris[] = [date('Y-m-d', strtotime($m[1])), trim($m[2])];
        }

        if (! $baris) {
            return back()->with('error', 'Isi tanggal dan nama, atau daftar hari libur per baris.');
        }

        $ditambah = 0;
        $dilewati = 0;
        foreach ($baris as [$tanggal, $nama]) {
            $ada = Holiday::whereDate('tanggal', $tanggal)->exists();
            if ($ada) {
                $dilewati++;
                continue;
            }
            Holiday::create(['tanggal' => $tanggal, 'nama' => $nama, 'sumber' => 'manual']);
            $ditambah++;
        }

        return redirect()->route('admin-settings.index')->with('status',
            "{$ditambah} hari libur ditambahkan"
            . ($dilewati ? ", {$dilewati} dilewati karena tanggalnya sudah ada" : '') . '.');
    }

    public function destroyHoliday($id)
    {
        Holiday::findOrFail($id)->delete();

        return redirect()->route('admin-settings.index')
            ->with('status', 'Hari libur dihapus.');
    }

    /**
     * Langkah 1 impor dari API: ambil daftar tahun tertentu, tampilkan
     * pratinjau. Belum ada yang disimpan; yang sudah ada di tabel
     * ditandai dan tidak akan ditimpa.
     */
    public function previewImportHolidays(Request $request)
    {
        $request->validate(['tahun_impor' => 'required|integer|min:2020|max:2100']);
        $tahun = (int) $request->tahun_impor;

        if (! Schema::hasTable('holidays')) {
            return back()->with('error', 'Tabel hari libur belum ada. Jalankan migrasi dulu di server.');
        }

        $url = env('HARI_LIBUR_API_URL', 'https://api-harilibur.vercel.app/api');

        try {
            $response = Http::timeout(15)->get($url, ['year' => $tahun]);
        } catch (\Exception $e) {
            return back()->with('error',
                'API hari libur tidak bisa dihubungi. Coba lagi nanti, atau isi manual per baris di bawah.');
        }

        if (! $response->successful()) {
            return back()->with('error',
                "API hari libur menjawab status {$response->status()}. Isi manual per baris di bawah bila perlu.");
        }

        $daftar = HariLibur::parseApiResponse($response->json(), $tahun);

        if (! $daftar) {
            return back()->with('error',
                "API tidak mengembalikan hari libur nasional untuk tahun {$tahun} "
                . '(mungkin SKB-nya belum terbit di API, atau formatnya berubah). '
                . 'Isi manual per baris di bawah.');
        }

        $sudahAda = Holiday::whereIn('tanggal', array_column($daftar, 'tanggal'))
            ->pluck('tanggal')
            ->map(fn ($t) => date('Y-m-d', strtotime((string) $t)))
            ->all();

        foreach ($daftar as &$item) {
            $item['sudah_ada'] = in_array($item['tanggal'], $sudahAda, true);
        }
        unset($item);

        session(['pratinjau_impor_libur' => ['tahun' => $tahun, 'daftar' => $daftar]]);

        return redirect()->route('admin-settings.index');
    }

    /** Langkah 2 impor: simpan pratinjau, hanya yang belum ada. */
    public function confirmImportHolidays()
    {
        $pratinjau = session('pratinjau_impor_libur');
        session()->forget('pratinjau_impor_libur');

        if (! $pratinjau || empty($pratinjau['daftar'])) {
            return back()->with('error', 'Pratinjau impor sudah tidak ada. Ambil dari API lagi.');
        }

        $ditambah = 0;
        $dilewati = 0;
        foreach ($pratinjau['daftar'] as $item) {
            if (Holiday::whereDate('tanggal', $item['tanggal'])->exists()) {
                $dilewati++;
                continue;
            }
            Holiday::create([
                'tanggal' => $item['tanggal'],
                'nama' => $item['nama'],
                'sumber' => 'api',
            ]);
            $ditambah++;
        }

        return redirect()->route('admin-settings.index')->with('status',
            "Impor hari libur {$pratinjau['tahun']}: {$ditambah} ditambahkan"
            . ($dilewati ? ", {$dilewati} dilewati karena sudah ada (tidak ditimpa)" : '') . '.');
    }
}
