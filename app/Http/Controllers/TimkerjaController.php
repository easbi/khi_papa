<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Timkerja;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use DB;

class TimkerjaController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $query =  DB::table('master_tim_kerja')
            ->join('users', 'master_tim_kerja.nip_ketua_tim', '=', 'users.nip')
            ->select('users.fullname as ketua_tim_kerja', 'master_tim_kerja.*');

        $tahun = request()->get('tahun', date('Y'));
        $query->where('master_tim_kerja.tahun_kerja', $tahun);

        $timkerja = $query->get();
        return view('mastertim.index', compact('timkerja'))->with('i');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $candidate=  DB::table('users')->select('nip', 'fullname')->where('id', '!=', 2)->get();
        $tahunBerikutnyaTerbuka = AppSetting::pendaftaranTahunBerikutnyaTerbuka();
        return view('mastertim.create', compact('candidate', 'tahunBerikutnyaTerbuka'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $tahunBerjalan = (int) date('Y');
        $tahunBerikutnyaTerbuka = AppSetting::pendaftaranTahunBerikutnyaTerbuka();
        $tahunDiizinkan = $tahunBerikutnyaTerbuka
            ? $tahunBerjalan . ',' . ($tahunBerjalan + 1)
            : (string) $tahunBerjalan;
        $request->validate([
            'nama_tim_kerja' => 'required|string|max:255',
            'nip_ketua_tim' => 'required',
            'tahun_kerja' => 'required|integer|in:' . $tahunDiizinkan,
        ], [
            'tahun_kerja.in' => $tahunBerikutnyaTerbuka
                ? 'Tahun kerja hanya boleh tahun berjalan atau tahun berikutnya.'
                : 'Pendaftaran tim kerja tahun ' . ($tahunBerjalan + 1) . ' sedang ditutup. Hubungi admin untuk membukanya di menu Pengaturan Admin.',
        ]);

        $result = Timkerja::create([
            'nama_tim_kerja' => $request->nama_tim_kerja,
            'nip_ketua_tim' => $request->nip_ketua_tim,
            'tahun_kerja' => $request->tahun_kerja,
            'created_by' => Auth::user()->id,
        ]);

        return redirect()->route('timkerja.index', ['tahun' => $request->tahun_kerja])
                        ->with('success','Lisensi Aplikasi Sukses Ditambahkan!');
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Timkerja  $timkerja
     * @return \Illuminate\Http\Response
     */
    public function show(Timkerja $timkerja)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Timkerja  $timkerja
     * @return \Illuminate\Http\Response
     */
    public function edit(Timkerja $timkerja)
    {
        $this->pastikanKetuaAtauAdmin($timkerja->id);
        $candidate=  DB::table('users')->select('nip', 'fullname')->where('id', '!=', 2)->get();
        return view('mastertim.edit', compact('timkerja', 'candidate'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Timkerja  $timkerja
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Timkerja $timkerja)
    {
        $this->pastikanKetuaAtauAdmin($timkerja->id);
        $request->validate([
            'nama_tim_kerja' => 'required|string|max:255',
            'nip_ketua_tim' => 'required',
            'tahun_kerja' => 'required|integer|min:2023|max:' . ((int) date('Y') + 1),
        ]);

        $timkerja->update([
            'nama_tim_kerja' => $request->nama_tim_kerja,
            'nip_ketua_tim' => $request->nip_ketua_tim,
            'tahun_kerja' => $request->tahun_kerja,
            'created_by' => Auth::user()->id,
        ]);

        // Redirect ke halaman yang sesuai dengan pesan sukses
        return redirect()->route('timkerja.index', ['tahun' => $timkerja->tahun_kerja])->with('success', 'Tim berhasil diperbarui!');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Timkerja  $timkerja
     * @return \Illuminate\Http\Response
     */
    public function destroy(Timkerja $timkerja)
    {
        $this->pastikanKetuaAtauAdmin($timkerja->id);
        $tahun = $timkerja->tahun_kerja;
        $timkerja->delete();
        return redirect()->route('timkerja.index', ['tahun' => $tahun])->with('success', 'Tim berhasil dihapus!');

    }

    /** Pratinjau salin satu tim ke tahun berikutnya (opt-in per tim). */
    public function salinPreview(Timkerja $timkerja)
    {
        $this->pastikanBolehSalin($timkerja);
        $tahunTujuan = (int) $timkerja->tahun_kerja + 1;
        $terbuka = $this->salinTerbuka($tahunTujuan);
        $projects = DB::table('master_project')->where('tim_kerja_id', $timkerja->id)->orderBy('nama_project')->get();
        foreach ($projects as $p) {
            $p->kegiatan = DB::table('master_kegiatan_utama')->where('project_id', $p->id)->orderBy('nama_kegiatan_utama')->get();
            foreach ($p->kegiatan as $k) {
                $k->anggota = DB::table('master_assign_anggota')
                    ->leftJoin('users', 'users.nip', '=', 'master_assign_anggota.anggota_nip')
                    ->where('master_assign_anggota.kegiatan_utama_id', $k->id)
                    ->select('master_assign_anggota.*', 'users.fullname as nama_anggota')->get();
            }
        }
        $timTujuanAda = DB::table('master_tim_kerja')->where('nama_tim_kerja', $timkerja->nama_tim_kerja)
            ->where('tahun_kerja', $tahunTujuan)->exists();
        return view('mastertim.salin', compact('timkerja', 'tahunTujuan', 'terbuka', 'projects', 'timTujuanAda'));
    }

    /** Eksekusi salin per tim, anti-dobel, satu transaksi. */
    public function salinStore(Request $request, Timkerja $timkerja)
    {
        $this->pastikanBolehSalin($timkerja);
        $tahunTujuan = (int) $timkerja->tahun_kerja + 1;
        if (! $this->salinTerbuka($tahunTujuan)) {
            return back()->withErrors(['salin' => 'Pendaftaran tim kerja tahun ' . $tahunTujuan . ' sedang ditutup. Hubungi admin untuk membukanya di menu Pengaturan Admin.']);
        }
        $request->validate([
            'nama_tim_kerja' => 'required|string|max:255',
            'project_ids' => 'nullable|array', 'project_ids.*' => 'integer',
            'kegiatan_ids' => 'nullable|array', 'kegiatan_ids.*' => 'integer',
            'anggota_ids' => 'nullable|array', 'anggota_ids.*' => 'integer',
        ]);
        $projectIds = collect($request->input('project_ids', []))->map(fn ($v) => (int) $v);
        $kegiatanIds = collect($request->input('kegiatan_ids', []))->map(fn ($v) => (int) $v);
        $anggotaIds = collect($request->input('anggota_ids', []))->map(fn ($v) => (int) $v);
        $hasil = ['tim_baru' => 0, 'project_baru' => 0, 'kegiatan_baru' => 0, 'anggota_baru' => 0, 'dilewati' => 0];

        DB::transaction(function () use ($request, $timkerja, $tahunTujuan, $projectIds, $kegiatanIds, $anggotaIds, &$hasil) {
            $timTujuan = DB::table('master_tim_kerja')->where('nama_tim_kerja', $request->nama_tim_kerja)
                ->where('tahun_kerja', $tahunTujuan)->first();
            if ($timTujuan) { $hasil['dilewati']++; $timTujuanId = $timTujuan->id; }
            else {
                $timTujuanId = $this->salinBaris('master_tim_kerja', $timkerja, [
                    'nama_tim_kerja' => $request->nama_tim_kerja, 'tahun_kerja' => $tahunTujuan,
                    'created_by' => Auth::user()->id]);
                $hasil['tim_baru']++;
            }
            $projects = DB::table('master_project')->where('tim_kerja_id', $timkerja->id)
                ->whereIn('id', $projectIds)->get();
            foreach ($projects as $p) {
                $pTujuan = DB::table('master_project')->where('tim_kerja_id', $timTujuanId)
                    ->where('nama_project', $p->nama_project)->first();
                if ($pTujuan) { $hasil['dilewati']++; $pTujuanId = $pTujuan->id; }
                else {
                    $pTujuanId = $this->salinBaris('master_project', $p, [
                        'tim_kerja_id' => $timTujuanId, 'created_by' => Auth::user()->id]);
                    $hasil['project_baru']++;
                }
                $kegiatans = DB::table('master_kegiatan_utama')->where('project_id', $p->id)
                    ->whereIn('id', $kegiatanIds)->get();
                foreach ($kegiatans as $k) {
                    $kTujuan = DB::table('master_kegiatan_utama')->where('project_id', $pTujuanId)
                        ->where('nama_kegiatan_utama', $k->nama_kegiatan_utama)->first();
                    if ($kTujuan) { $hasil['dilewati']++; $kTujuanId = $kTujuan->id; }
                    else {
                        $kTujuanId = $this->salinBaris('master_kegiatan_utama', $k, [
                            'tim_kerja_id' => $timTujuanId, 'project_id' => $pTujuanId,
                            'created_by' => Auth::user()->id]);
                        $hasil['kegiatan_baru']++;
                    }
                    $anggotas = DB::table('master_assign_anggota')->where('kegiatan_utama_id', $k->id)
                        ->whereIn('id', $anggotaIds)->get();
                    foreach ($anggotas as $a) {
                        $ada = DB::table('master_assign_anggota')->where('kegiatan_utama_id', $kTujuanId)
                            ->where('anggota_nip', $a->anggota_nip)->exists();
                        if ($ada) { $hasil['dilewati']++; continue; }
                        $this->salinBaris('master_assign_anggota', $a, [
                            'tim_kerja_id' => $timTujuanId, 'project_id' => $pTujuanId,
                            'kegiatan_utama_id' => $kTujuanId, 'created_by' => Auth::user()->id]);
                        $hasil['anggota_baru']++;
                    }
                }
            }
        });

        $pesan = "Salin ke {$tahunTujuan} selesai: {$hasil['tim_baru']} tim, {$hasil['project_baru']} proyek, "
            . "{$hasil['kegiatan_baru']} kegiatan utama, {$hasil['anggota_baru']} alokasi anggota baru; "
            . "{$hasil['dilewati']} dilewati karena sudah ada. Hasil salinan bisa diubah lagi lewat menu Manajemen Tim Kerja.";
        return redirect()->route('timkerja.index', ['tahun' => $tahunTujuan])->with('success', $pesan);
    }

    private function pastikanBolehSalin(Timkerja $timkerja): void
    {
        abort_unless(Auth::user()->id == 1 || Auth::user()->nip == $timkerja->nip_ketua_tim, 403);
    }

    private function salinTerbuka(int $tahunTujuan): bool
    {
        return $tahunTujuan <= (int) date('Y') || AppSetting::pendaftaranTahunBerikutnyaTerbuka();
    }

    /** Salin satu baris: semua kolom kecuali id/timestamps, timpa $override. */
    private function salinBaris(string $tabel, $sumber, array $override): int
    {
        $data = $sumber instanceof \Illuminate\Database\Eloquent\Model
            ? $sumber->getAttributes() : (array) $sumber;
        unset($data['id'], $data['created_at'], $data['updated_at']);
        $kolom = \Illuminate\Support\Facades\Schema::getColumnListing($tabel);
        $data = array_intersect_key($data, array_flip($kolom));
        foreach ($override as $k => $v) { if (in_array($k, $kolom, true)) $data[$k] = $v; }
        if (in_array('created_at', $kolom, true)) $data['created_at'] = now();
        if (in_array('updated_at', $kolom, true)) $data['updated_at'] = now();
        return DB::table($tabel)->insertGetId($data);
    }

    /** Mutasi tim existing: hanya ketua tim itu atau admin id 1. */
    private function pastikanKetuaAtauAdmin($timKerjaId): void
    {
        $nipKetua = DB::table('master_tim_kerja')->where('id', $timKerjaId)->value('nip_ketua_tim');
        abort_unless(Auth::user()->id == 1 || ($nipKetua !== null && Auth::user()->nip == $nipKetua), 403);
    }
}
