<?php

namespace App\Http\Controllers;

use App\Helpers\HariLibur;
use App\Helpers\MotivasiHarian;
use App\Models\Motivasi;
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
            'motivasi' => Schema::hasTable('motivasi')
                ? Motivasi::orderByDesc('aktif')->orderBy('id')->get()
                : collect(),
            'tabelMotivasiSiap' => Schema::hasTable('motivasi'),
            'pratinjauMotivasi' => session('pratinjau_motivasi_api'),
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

    /** Tambah kata motivasi manual; langsung aktif bila dicentang. */
    public function storeMotivasi(Request $request)
    {
        if (! Schema::hasTable('motivasi')) {
            return back()->with('error', 'Tabel motivasi belum ada. Jalankan migrasi dulu di server.');
        }

        $data = $request->validate([
            'isi' => 'required|string|max:1000',
            'penulis' => 'nullable|string|max:255',
            'jenis' => 'required|in:kutipan,hadist',
            'tema' => 'nullable|string|max:50',
            'aktif' => 'nullable|boolean',
        ]);

        if (Motivasi::where('isi_hash', Motivasi::hashIsi($data['isi']))->exists()) {
            return back()->withInput()->with('error', 'Kata motivasi itu sudah ada di daftar.');
        }

        Motivasi::create([
            'isi' => trim($data['isi']),
            'penulis' => $data['penulis'] ?? null,
            'jenis' => $data['jenis'],
            'tema' => $data['tema'] ?? null,
            'aktif' => $request->boolean('aktif', true),
            'sumber' => 'manual',
        ]);

        return redirect()->route('admin-settings.index')
            ->with('status', 'Kata motivasi ditambahkan.');
    }

    public function updateMotivasi(Request $request, $id)
    {
        $data = $request->validate([
            'isi' => 'required|string|max:1000',
            'penulis' => 'nullable|string|max:255',
            'jenis' => 'required|in:kutipan,hadist',
            'tema' => 'nullable|string|max:50',
            'aktif' => 'nullable|boolean',
        ]);

        $motivasi = Motivasi::findOrFail($id);

        $bentrok = Motivasi::where('isi_hash', Motivasi::hashIsi($data['isi']))
            ->where('id', '!=', $motivasi->id)->exists();
        if ($bentrok) {
            return back()->with('error', 'Kata motivasi itu sudah ada di daftar.');
        }

        $motivasi->update([
            'isi' => trim($data['isi']),
            'penulis' => $data['penulis'] ?? null,
            'jenis' => $data['jenis'],
            'tema' => $data['tema'] ?? null,
            'aktif' => $request->boolean('aktif'),
        ]);

        return redirect()->route('admin-settings.index')
            ->with('status', 'Kata motivasi diperbarui.');
    }

    /** Aktif/nonaktif: yang tidak aktif tidak akan tampil. */
    public function toggleMotivasi($id)
    {
        $motivasi = Motivasi::findOrFail($id);
        $motivasi->update(['aktif' => ! $motivasi->aktif]);

        return redirect()->route('admin-settings.index')->with('status',
            $motivasi->aktif
                ? 'Kata motivasi diaktifkan dan bisa tampil di pengingat.'
                : 'Kata motivasi dinonaktifkan dan tidak akan tampil.');
    }

    public function destroyMotivasi($id)
    {
        Motivasi::findOrFail($id)->delete();

        return redirect()->route('admin-settings.index')
            ->with('status', 'Kata motivasi dihapus.');
    }

    /**
     * Langkah 1 ambil dari API: pratinjau kutipan ZenQuotes.
     * Belum ada yang disimpan.
     */
    public function previewMotivasiApi()
    {
        if (! Schema::hasTable('motivasi')) {
            return back()->with('error', 'Tabel motivasi belum ada. Jalankan migrasi dulu di server.');
        }

        try {
            $daftar = MotivasiHarian::ambilDaftarDariApi(10);
        } catch (\Exception $e) {
            $daftar = [];
        }

        if (! $daftar) {
            return back()->with('error',
                'API kutipan tidak bisa dihubungi atau formatnya berubah. '
                . 'Coba lagi nanti, atau tambah manual di bawah.');
        }

        $sudahAda = Motivasi::whereIn('isi_hash',
            array_map(fn ($item) => Motivasi::hashIsi($item['isi']), $daftar))
            ->pluck('isi_hash')->all();

        foreach ($daftar as &$item) {
            $item['sudah_ada'] = in_array(Motivasi::hashIsi($item['isi']), $sudahAda, true);
        }
        unset($item);

        session(['pratinjau_motivasi_api' => $daftar]);

        return redirect()->route('admin-settings.index');
    }

    /**
     * Langkah 2: simpan pratinjau sebagai menunggu (tidak aktif).
     * Admin mengaktifkan satu per satu yang disetujui.
     */
    public function confirmMotivasiApi()
    {
        $daftar = session('pratinjau_motivasi_api');
        session()->forget('pratinjau_motivasi_api');

        if (! $daftar) {
            return back()->with('error', 'Pratinjau kutipan sudah tidak ada. Ambil dari API lagi.');
        }

        $ditambah = 0;
        $dilewati = 0;
        foreach ($daftar as $item) {
            if (Motivasi::where('isi_hash', Motivasi::hashIsi($item['isi']))->exists()) {
                $dilewati++;
                continue;
            }
            Motivasi::create([
                'isi' => $item['isi'],
                'penulis' => $item['penulis'] ?? null,
                'jenis' => 'kutipan',
                'tema' => 'umum',
                'aktif' => false,
                'sumber' => 'api',
            ]);
            $ditambah++;
        }

        return redirect()->route('admin-settings.index')->with('status',
            "{$ditambah} kutipan dari API masuk sebagai menunggu"
            . ($dilewati ? ", {$dilewati} dilewati karena sudah ada" : '')
            . '. Aktifkan yang disetujui supaya bisa tampil.');
    }
}
