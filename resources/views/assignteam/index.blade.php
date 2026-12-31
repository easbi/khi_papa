@extends('layouts.template')
@section('content')

<div class="alokasi-kepala">
    <div>
        <h3 class="alokasi-judul">Alokasi Tim</h3>
        <div class="alokasi-kantor">BPS Kota Padang Panjang</div>
    </div>
    <div class="alokasi-aksi">
        <a href="{{ route('assigntim.create') }}" class="btn btn-primary btn-sm">Alokasikan Anggota Tim</a>
        <a href="{{ route('assigntim.export.excel') }}" class="btn btn-outline-secondary btn-sm">Unduh Data</a>
    </div>
</div>

<style>
    .alokasi-kepala { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; flex-wrap:wrap; padding:18px 0 14px; }
    .alokasi-judul { font-size:24px; font-weight:700; color:#343a40; margin:0; line-height:1.2; }
    .alokasi-kantor { font-size:13px; color:#5a6169; margin-top:2px; }
    .alokasi-aksi { display:flex; gap:6px; flex-wrap:wrap; margin-left:auto; }
    .btn-primary { background-color:#0069d9; border-color:#0069d9; }
    .btn-primary:hover, .btn-primary:focus { background-color:#0056b3; border-color:#0056b3; }
    .alert-success { background-color:#e6f7ee; border-color:#b7e4c7; color:#0f6b3c; }
    .pohon-kartu { --aksen: #64748b; --aksen-lembut: #f1f5f9; border: 1px solid #e1e5eb; border-left: 5px solid var(--aksen);
        border-radius: 14px; background: #fff; margin-bottom: 14px; overflow: hidden; box-shadow: 0 2px 10px rgba(30,41,59,.07); }
    .pohon-kepala { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; padding: 14px 16px; cursor: pointer;
        background: linear-gradient(90deg, var(--aksen-lembut), #fff 65%); }
    .pohon-inisial { flex: none; width: 42px; height: 42px; border-radius: 12px; background: var(--aksen); color: #fff;
        display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 13px; letter-spacing: .02em;
        box-shadow: 0 3px 8px rgba(30,41,59,.18); }
    .pohon-panah { color: var(--aksen); font-weight: 700; }
    .pohon-cabang { border-left-color: var(--aksen); opacity: 1; }
    .pohon-kegiatan::before { border-top-color: var(--aksen); }
    .pohon-kegiatan:hover, .pohon-proyek-kepala:hover { background: var(--aksen-lembut); }
    .pohon-proyek-kepala { border-radius: 8px; }
    .pohon-judul { font-weight: 700; font-size: 17px; color: #343a40; }
    .pohon-kartu-ketua { border-color: #fed7aa; box-shadow: 0 3px 14px rgba(234,88,12,.16); }
    .pohon-label-ketua { display: inline-block; vertical-align: 2px; margin-left: 8px; background: #ea580c; color: #fff;
        border-radius: 999px; padding: 2px 9px; font-size: 12px; font-weight: 700; white-space: nowrap; }
    .pohon-sub { color: #5a6169; font-size: 13px; margin-top: 2px; }
    .pohon-isi { padding: 0 16px 10px; }
    .pohon-proyek { border-top: 1px solid #eef0f3; }
    .pohon-proyek-kepala { display: flex; align-items: center; gap: 8px; padding: 10px 2px; cursor: pointer; }
    .pohon-proyek-nama { font-weight: 600; font-size: 16px; color: #343a40; }
    .pohon-hitung { color: #5a6169; font-size: 13px; white-space: nowrap; }
    .pohon-panah { color: var(--aksen); font-size: 13px; width: 14px; text-align: center; flex: none; }
    .pohon-cabang { margin-left: 31px; border-left: 2px solid var(--aksen); padding-left: 16px; }
    .pohon-kegiatan { position: relative; display: flex; align-items: center; gap: 8px; padding: 8px 2px; cursor: pointer; border-radius: 8px; }
    .pohon-kegiatan:hover { background: #f7f9fb; }
    .pohon-kegiatan::before { content: ''; position: absolute; left: -16px; top: 50%; width: 12px; border-top: 2px solid var(--aksen); }
    .pohon-kegiatan-nama { font-size: 14px; font-weight: 400; flex: 1; min-width: 0; }
    .pohon-ringkas { color: #5a6169; font-size: 13px; white-space: nowrap; }
    .pohon-label-kosong { background: #fff3e0; color: #b35c00; border: 1px solid #ffcc80; border-radius: 999px; padding: 1px 8px; font-size: 12px; font-weight: 600; white-space: nowrap; }
    .pohon-titik { background: none; border: none; color: #868e96; cursor: pointer; font-size: 20px; line-height: 1; width: 32px; height: 32px; padding: 0; border-radius: 8px; flex: none; display: inline-flex; align-items: center; justify-content: center; }
    .pohon-titik:hover { background: #e9ecef; color: #3d5170; }
    .pohon-tahun { font-size: 18px; color: #5a6169; white-space: nowrap; width: 24px; text-align: center; flex: none; }
    .pohon-proyek.terbuka .pohon-label-proyek { display: none; }
    .pohon-saring-aktif { background: #fff3e0 !important; border-color: #ffcc80 !important; color: #b35c00 !important; font-weight: 600; }
    .ringkas-baris { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; }
    .ringkas-kartu { --warna: #2563eb; --warna-lembut: #eff6ff; flex: 1 1 120px; border: 1px solid #e1e5eb; border-top: 4px solid var(--warna);
        border-radius: 14px; background: linear-gradient(180deg, var(--warna-lembut), #fff 70%); padding: 12px 14px; text-align: left;
        box-shadow: 0 2px 8px rgba(30,41,59,.06); }
    .ringkas-ikon { color: var(--warna); font-size: 22px; vertical-align: -4px; margin-right: 6px; }
    .ringkas-angka { color: var(--warna); }
    .warna-tim { --warna: #64748b; --warna-lembut: #f1f5f9; }
    .warna-proyek { --warna: #64748b; --warna-lembut: #f1f5f9; }
    .warna-kegiatan { --warna: #64748b; --warna-lembut: #f1f5f9; }
    .warna-kosong { --warna: #d97706; --warna-lembut: #fffbeb; }
    .warna-belum { --warna: #dc2626; --warna-lembut: #fef2f2; }
    .warna-belum-aman { --warna: #15803d; --warna-lembut: #f0fdf4; }
    button.ringkas-kartu { cursor: pointer; font: inherit; }
    button.ringkas-kartu:hover { border-color: #c3cad4; }
    .ringkas-angka { font-size: 22px; font-weight: 700; line-height: 1.1; }
    .ringkas-label { color: #5a6169; font-size: 13px; margin-top: 2px; }
    .ringkas-perhatian { background: #fff8ef; border-color: #ffcc80; }
    .ringkas-perhatian .ringkas-angka { color: #b35c00; }
    .pohon-kendali { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 12px; }
    /* Bilah filter di paling atas, lengket di bawah navbar (z di bawah panel kelola 1040/1050) */
    .filter-bilah { position: sticky; top: 60px; z-index: 1010; background: #fff; border: 1px solid #e1e5eb;
        border-radius: 14px; box-shadow: 0 4px 16px rgba(30,41,59,.10); padding: 10px 12px; margin-bottom: 12px; }
    .filter-bilah .btn, .filter-bilah .form-control { font-size: 13px; height: 36px; }
    .filter-bilah .btn { display: inline-flex; align-items: center; }
    .filter-baris { display: flex; align-items: center; gap: 8px 10px; flex-wrap: wrap; }
    .filter-grup { display: flex; flex-direction: column; gap: 4px; }
    .filter-cari { flex: 1 1 240px; }
    .filter-cari input { width: 100%; }
    .filter-tombol { display: flex; gap: 6px; flex-wrap: wrap; }
    .filter-pemisah { width: 1px; align-self: stretch; background: #e1e5eb; }
    #pohon-peran { width: auto; }
    #pohon-peran.pohon-saring-aktif { background: #2563eb; border-color: #2563eb; color: #fff; font-weight: 600; }
    @media (max-width: 767px) {
        .filter-bilah { top: 60px; padding: 10px 12px; }
        .filter-pemisah { display: none; }
        .filter-cari { flex-basis: 100%; }
    }
    /* Panel kelola */
    .panel-latar { display: none; position: fixed; inset: 0; background: rgba(30, 41, 59, .45); z-index: 1040; }
    .panel-kelola { display: none; position: fixed; z-index: 1050; background: #fff; overflow-y: auto;
        top: 0; right: 0; height: 100%; width: min(420px, 100vw); box-shadow: -4px 0 24px rgba(0,0,0,.18); padding: 18px; }
    .panel-kelola { border-top: 5px solid var(--aksen-panel, #2563eb); }
    .panel-kelola h5 { font-size: 18px; font-weight: 700; margin: 0 32px 2px 0; color: var(--aksen-panel, #1e293b); }
    .panel-sub { color: #868e96; font-size: 13px; margin-bottom: 14px; }
    .panel-tutup { position: absolute; top: 12px; right: 12px; background: none; border: none; font-size: 22px; color: #868e96; cursor: pointer; }
    .panel-bagian { border-top: 1px solid #eef0f3; padding: 14px 0; }
    .panel-bagian h6 { font-size: 13px; text-transform: uppercase; letter-spacing: .04em; color: #868e96; margin-bottom: 10px; }
    .panel-chip { display: inline-flex; align-items: center; gap: 4px; background: #f5f6f8; border: 1px solid #e1e5eb; border-radius: 999px; padding: 3px 6px 3px 10px; font-size: 13px; margin: 0 4px 6px 0; }
    .panel-chip form { display: inline; margin: 0; }
    .panel-chip button { background: none; border: none; color: #868e96; cursor: pointer; padding: 0 4px; font-size: 13px; }
    .panel-bahaya { color: #c4183c; }
    .cek-anggota-list { max-height: 240px; overflow-y: auto; border: 1px solid #e1e5eb; border-radius: 10px; padding: 6px; margin-bottom: 10px; }
    .cek-anggota-baris { display: flex; align-items: center; gap: 10px; padding: 8px 10px; border-radius: 8px; margin: 0; cursor: pointer; font-size: 15px; }
    .cek-anggota-baris:hover { background: #f5f6f8; }
    .cek-anggota-baris input { width: 18px; height: 18px; flex: none; }
    .cek-anggota-baris.sudah { color: #868e96; cursor: default; }
    .cek-anggota-label { margin-left: auto; font-size: 11px; color: #868e96; background: #eef0f3; border-radius: 999px; padding: 2px 8px; white-space: nowrap; }
    .cek-anggota-alat { display: flex; align-items: center; gap: 8px; margin-bottom: 10px; flex-wrap: wrap; }
    .cek-anggota-alat .terpilih { margin-left: auto; color: #868e96; font-size: 13px; }
    @media (max-width: 767px) {
        .panel-kelola { top: auto; bottom: 0; left: 0; right: 0; width: 100vw; height: auto; max-height: 88vh;
            border-radius: 16px 16px 0 0; box-shadow: 0 -4px 24px rgba(0,0,0,.2); }
        .pohon-ringkas { white-space: normal; text-align: right; }
    }
</style>

@php
    $jumlahPegawai = $candidate->count();
    $totalKosong = 0;
    $totalProyek = 0;
    $totalKegiatan = 0;
    $nipTeralokasi = [];
    foreach ($tims as $timHitung) {
        $totalProyek += $timHitung->projects->count();
        foreach ($timHitung->projects as $proyekHitung) {
            $totalKegiatan += $proyekHitung->kegiatan->count();
            foreach ($proyekHitung->kegiatan as $kegiatanHitung) {
                if ($kegiatanHitung->anggota->isEmpty()) $totalKosong++;
                foreach ($kegiatanHitung->anggota as $anggotaHitung) {
                    $nipTeralokasi[$anggotaHitung->anggota_nip] = true;
                }
            }
        }
    }
    $pegawaiBelumTeralokasi = $candidate->filter(fn($p) => !isset($nipTeralokasi[$p->nip]))->values();
@endphp

<section class="filter-bilah" aria-label="Filter alokasi">
    <div class="filter-baris">
        <div class="filter-grup">
            @php $currentYear = date('Y'); @endphp
            <form method="GET" action="{{ route('assigntim.index') }}">
                <div class="input-group input-group-sm">
                    <select name="tahun" id="filter-tahun" aria-label="Tahun" class="form-control form-control-sm">
                        @for($y = $currentYear - 5; $y <= $currentYear + 1; $y++)
                            <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                    <div class="input-group-append">
                        <button class="btn btn-secondary btn-sm" type="submit">Terapkan</button>
                        <a href="{{ route('assigntim.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                    </div>
                </div>
            </form>
        </div>
        <div class="filter-grup filter-cari">
            <input type="search" id="pohon-cari" aria-label="Cari" class="form-control form-control-sm"
                   placeholder="Tim, proyek, kegiatan, atau nama anggota…">
        </div>
        <div class="filter-grup">
            <div class="filter-tombol">
                <select id="pohon-peran" class="form-control form-control-sm" aria-label="Saring peran saya" title="Saring menurut peran saya di tim">
                    <option value="semua" selected>Semua tim</option>
                    <option value="saya">Tim saya</option>
                    <option value="ketua">Saya ketua</option>
                    <option value="anggota">Saya anggota</option>
                </select>
                @if ($totalKosong > 0)
                <button type="button" id="pohon-saring-kosong" class="btn btn-outline-secondary btn-sm" aria-pressed="false">
                    Belum ada anggota: {{ $totalKosong }}
                </button>
                @endif
            </div>
        </div>
        <div class="filter-pemisah" aria-hidden="true"></div>
        <div class="filter-grup">
            <div class="filter-tombol">
                <button type="button" id="pohon-buka-semua" class="btn btn-outline-secondary btn-sm">Buka semua</button>
                <button type="button" id="pohon-tutup-semua" class="btn btn-outline-secondary btn-sm">Tutup semua</button>
            </div>
        </div>
    </div>
</section>

<div class="ringkas-baris" aria-label="Ringkasan alokasi tahun {{ $tahun }}">
    <div class="ringkas-kartu warna-tim"><div class="ringkas-angka"><i class="material-icons ringkas-ikon">groups</i>{{ $tims->count() }}</div><div class="ringkas-label">Tim kerja</div></div>
    <div class="ringkas-kartu warna-proyek"><div class="ringkas-angka"><i class="material-icons ringkas-ikon">folder_open</i>{{ $totalProyek }}</div><div class="ringkas-label">Proyek</div></div>
    <div class="ringkas-kartu warna-kegiatan"><div class="ringkas-angka"><i class="material-icons ringkas-ikon">assignment</i>{{ $totalKegiatan }}</div><div class="ringkas-label">Kegiatan utama</div></div>
    <button type="button" id="ringkas-kosong" class="ringkas-kartu warna-kosong {{ $totalKosong > 0 ? 'ringkas-perhatian' : '' }}"
            aria-pressed="false" title="Saring kegiatan yang belum ada anggota">
        <div class="ringkas-angka"><i class="material-icons ringkas-ikon">person_off</i>{{ $totalKosong }}</div><div class="ringkas-label">Kegiatan belum ada anggota</div>
    </button>
    <button type="button" id="ringkas-belum" class="ringkas-kartu {{ $pegawaiBelumTeralokasi->isNotEmpty() ? 'warna-belum ringkas-perhatian' : 'warna-belum-aman' }}"
            data-buka-panel="panel-belum-teralokasi" title="Lihat nama pegawai yang belum teralokasi">
        <div class="ringkas-angka"><i class="material-icons ringkas-ikon">{{ $pegawaiBelumTeralokasi->isNotEmpty() ? 'person_search' : 'check_circle' }}</i>{{ $pegawaiBelumTeralokasi->count() }}</div><div class="ringkas-label">Pegawai belum teralokasi</div>
    </button>
</div>
@if ($message = Session::get('success'))
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">×</span></button>
    <i class="fa fa-check mx-2"></i> {{ $message }}
</div>
@endif
@if ($errors->any())
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">×</span></button>
    {{ $errors->first() }}
</div>
@endif

@php
    $kodeTerpakai = [];
    // Tim yang user ketuai paling atas, urutan existing dipertahankan di dalam tiap kelompok
    $timsUrut = $tims->filter(fn($t) => Auth::user()->nip == $t->nip_ketua_tim)
        ->concat($tims->reject(fn($t) => Auth::user()->nip == $t->nip_ketua_tim));
@endphp
@forelse ($timsUrut as $tim)
@php
    $sayaKetua = Auth::user()->nip == $tim->nip_ketua_tim;
    $aksenTim = $sayaKetua ? '#ea580c' : '#64748b';
    $aksenLembutTim = $sayaKetua ? '#fff7ed' : '#f1f5f9';
    $namaKecil = strtolower($tim->nama_tim_kerja);
    $petaKode = ['kependudukan' => 'KDK', 'kesejahteraan' => 'KSR', 'kesra' => 'KSR', 'keuangan' => 'KEU',
        'diseminasi' => 'DSM', 'pengolahan' => 'PLH', 'kepegawaian' => 'KPG', 'perencanaan' => 'PRC',
        'humas' => 'HMS', 'distribusi' => 'DST', 'produksi' => 'PRD', 'sosial' => 'SOS', 'neraca' => 'NRC', 'umum' => 'UMU', 'hukum' => 'HKM', 'organisasi' => 'ORG'];
    $inisialTim = null;
    foreach ($petaKode as $kunci => $kode) {
        if (str_contains($namaKecil, $kunci)) { $inisialTim = $kode; break; }
    }
    if (!$inisialTim) {
        $abaikan = ['tim','kerja','dan','di','ke','dari','untuk','bidang','bagian','seksi','statistik'];
        $kataPenting = array_values(array_filter(preg_split('/[^a-zA-Z]+/', $namaKecil),
            fn($k) => $k !== '' && !in_array($k, $abaikan)));
        if (count($kataPenting) >= 3) {
            $inisialTim = strtoupper($kataPenting[0][0] . $kataPenting[1][0] . $kataPenting[2][0]);
        } elseif (count($kataPenting) === 2) {
            $inisialTim = strtoupper(substr($kataPenting[0], 0, 2) . $kataPenting[1][0]);
        } elseif (count($kataPenting) === 1) {
            $inisialTim = strtoupper(substr($kataPenting[0], 0, 3));
        } else {
            $inisialTim = 'TIM';
        }
    }
    $inisialTim = str_pad($inisialTim, 3, 'X');
    if (isset($kodeTerpakai[$inisialTim])) {
        $hurufCadangan = strtoupper(preg_replace('/[^a-zA-Z]/', '', $tim->nama_tim_kerja));
        foreach (str_split($hurufCadangan) as $huruf) {
            $calon = substr($inisialTim, 0, 2) . $huruf;
            if (!isset($kodeTerpakai[$calon])) { $inisialTim = $calon; break; }
        }
    }
    $kodeTerpakai[$inisialTim] = true;
    $bukaAwal = Auth::user()->nip == $tim->nip_ketua_tim || (Auth::user()->id == 1 && $loop->first);
    $kosongTim = 0;
    $sayaAnggota = false;
    foreach ($tim->projects as $p) {
        foreach ($p->kegiatan as $k) {
            if ($k->anggota->isEmpty()) $kosongTim++;
            if (!$sayaAnggota && $k->anggota->contains(fn($a) => $a->anggota_nip == Auth::user()->nip)) $sayaAnggota = true;
        }
    }
    $timSaya = $sayaKetua || $sayaAnggota;
@endphp
<div class="pohon-kartu{{ $sayaKetua ? ' pohon-kartu-ketua' : '' }}" style="--aksen: {{ $aksenTim }}; --aksen-lembut: {{ $aksenLembutTim }}" data-tim-saya="{{ $timSaya ? '1' : '0' }}" data-saya-ketua="{{ $sayaKetua ? '1' : '0' }}" data-saya-anggota="{{ $sayaAnggota ? '1' : '0' }}" data-cari="{{ strtolower($tim->nama_tim_kerja . ' ' . $tim->nama_ketua_tim) }}">
    <div class="pohon-kepala" data-toggle-kartu>
        <span class="pohon-inisial" aria-hidden="true">{{ $inisialTim }}</span>
        <div style="flex:1;min-width:0">
            <div class="pohon-judul">{{ $tim->nama_tim_kerja }}@if ($sayaKetua)<span class="pohon-label-ketua">Anda ketua</span>@endif</div>
            <div class="pohon-sub">Ketua: {{ $tim->nama_ketua_tim ?? '-' }} · {{ $tim->projects->count() }} proyek · {{ $tim->jumlahKegiatan }} kegiatan utama · {{ $tim->jumlahAnggota }} orang</div>
        </div>
        @if ($kosongTim > 0)
        <span class="pohon-label-kosong">{{ $kosongTim }} belum ada anggota</span>
        @endif
        <span class="pohon-tahun" aria-hidden="true"><span data-panah>{{ $bukaAwal ? '▾' : '▸' }}</span></span>
        @if ($tim->bolehUbah)
        <button type="button" class="pohon-titik" data-buka-panel="panel-tim-{{ $tim->id }}" title="Kelola tim" aria-label="Kelola tim">⋮</button>
        @endif
    </div>
    <div class="pohon-isi" @if(!$bukaAwal) style="display:none" @endif>
        @foreach ($tim->projects as $project)
        @php
            $orangProyek = [];
            $kosongProyek = 0;
            foreach ($project->kegiatan as $k) {
                if ($k->anggota->isEmpty()) $kosongProyek++;
                foreach ($k->anggota as $a) { $orangProyek[$a->anggota_nip] = true; }
            }
        @endphp
        <div class="pohon-proyek" data-cari="{{ strtolower($project->nama_project) }}">
            <div class="pohon-proyek-kepala" data-toggle-proyek>
                <span class="pohon-panah" data-panah-proyek>▸</span>
                <span class="pohon-proyek-nama">{{ $project->nama_project }}</span>
                <span class="pohon-hitung">{{ $project->kegiatan->count() }} kegiatan · {{ count($orangProyek) }} orang</span>
                @if ($kosongProyek > 0)
                <span class="pohon-label-kosong pohon-label-proyek">Belum ada anggota: {{ $kosongProyek }}</span>
                @endif
                <span style="flex:1"></span>
                @if ($tim->bolehUbah)
                <button type="button" class="pohon-titik" data-buka-panel="panel-proyek-{{ $project->id }}" title="Kelola proyek" aria-label="Kelola proyek">⋮</button>
                @endif
            </div>
            <div class="pohon-cabang" style="display:none">
                @foreach ($project->kegiatan as $kegiatan)
                @php
                    $namaAnggota = $kegiatan->anggota->map(fn($a) => $a->nama_anggota_tim ?? $a->anggota_nip);
                    if ($kegiatan->anggota->isEmpty()) {
                        $ringkas = '';
                    } elseif ($jumlahPegawai > 0 && $kegiatan->anggota->count() >= $jumlahPegawai) {
                        $ringkas = 'Semua pegawai (' . $kegiatan->anggota->count() . ')';
                    } else {
                        $depan = $namaAnggota->map(fn($n) => explode(' ', trim($n))[0]);
                        $tampil = $namaAnggota->take(3)->values()->map(function ($n, $i) use ($depan) {
                            return $depan->filter(fn($d) => $d === $depan[$i])->count() > 1 ? $n : $depan[$i];
                        });
                        $ringkas = $tampil->implode(', ')
                            . ($kegiatan->anggota->count() > 3 ? ', +' . ($kegiatan->anggota->count() - 3) : '');
                    }
                @endphp
                <div class="pohon-kegiatan" data-kosong="{{ $kegiatan->anggota->isEmpty() ? '1' : '0' }}"
                     data-buka-panel="panel-kegiatan-{{ $kegiatan->id }}"
                     data-cari="{{ strtolower($kegiatan->nama_kegiatan_utama . ' ' . $namaAnggota->implode(' ')) }}">
                    <span class="pohon-kegiatan-nama">{{ $kegiatan->nama_kegiatan_utama }}</span>
                    @if ($kegiatan->anggota->isEmpty())
                    <span class="pohon-label-kosong">Belum ada anggota</span>
                    @else
                    <span class="pohon-ringkas">{{ $ringkas }}</span>
                    @endif
                    <button type="button" class="pohon-titik" data-buka-panel="panel-kegiatan-{{ $kegiatan->id }}"
                            title="Kelola kegiatan" aria-label="Kelola kegiatan">⋮</button>
                </div>
                @endforeach
                @if ($project->kegiatan->isEmpty())
                <div class="pohon-hitung" style="padding:6px 2px">Belum ada kegiatan utama di proyek ini.</div>
                @endif
            </div>
        </div>
        @endforeach
        @if ($tim->projects->isEmpty())
        <div class="pohon-hitung" style="padding:6px 2px">Belum ada proyek di tim ini.</div>
        @endif
    </div>
</div>
@empty
<div class="alert alert-info">Belum ada tim kerja pada tahun {{ $tahun }}.</div>
@endforelse

<div id="pohon-kosong" class="alert alert-info" style="display:none">Tidak ada yang cocok.</div>

{{-- Panel kelola: satu wadah, isi per tim/proyek/kegiatan dipindah masuk saat dibuka --}}
<div class="panel-latar" id="panel-latar"></div>
<aside class="panel-kelola" id="panel-kelola" role="dialog" aria-modal="true">
    <button type="button" class="panel-tutup" id="panel-tutup" aria-label="Tutup">×</button>
    <div id="panel-isi"></div>
</aside>

<div id="panel-sumber" style="display:none">
    <section id="panel-belum-teralokasi" data-aksen="{{ $pegawaiBelumTeralokasi->isNotEmpty() ? '#dc2626' : '#15803d' }}">
        <h5>Pegawai belum teralokasi</h5>
        <div class="panel-sub">Belum masuk kegiatan utama mana pun pada tahun {{ $tahun }} · {{ $pegawaiBelumTeralokasi->count() }} orang</div>
        <div class="panel-bagian">
            @forelse ($pegawaiBelumTeralokasi as $pegawai)
            <span class="panel-chip" style="padding-right:10px">{{ $pegawai->fullname }}</span>
            @empty
            <span>Semua pegawai sudah teralokasi.</span>
            @endforelse
        </div>
    </section>
@foreach ($tims as $tim)
    @if ($tim->bolehUbah)
    <section id="panel-tim-{{ $tim->id }}" data-aksen="{{ Auth::user()->nip == $tim->nip_ketua_tim ? '#ea580c' : '#64748b' }}">
        <h5>{{ $tim->nama_tim_kerja }}</h5>
        <div class="panel-sub">Tim kerja · {{ $tim->tahun_kerja }} · Ketua: {{ $tim->nama_ketua_tim ?? '-' }}</div>
        <div class="panel-bagian">
            <h6>Ubah nama tim</h6>
            <form method="POST" action="{{ route('assigntim.kelompok.tim.update', $tim->id) }}">
                @csrf @method('PATCH')
                <input type="text" name="nama_tim_kerja" class="form-control form-control-sm mb-2" value="{{ $tim->nama_tim_kerja }}" required maxlength="255">
                <button class="btn btn-primary btn-sm" type="submit">Simpan</button>
            </form>
        </div>
        <div class="panel-bagian">
            <h6>Tambah proyek</h6>
            <form method="POST" action="{{ route('assigntim.kelompok.proyek.store', $tim->id) }}">
                @csrf
                <input type="text" name="nama_project" class="form-control form-control-sm mb-2" placeholder="Nama proyek" required maxlength="255">
                <button class="btn btn-primary btn-sm" type="submit">Tambah proyek</button>
            </form>
        </div>
    </section>
    @endif
    @foreach ($tim->projects as $project)
        @if ($tim->bolehUbah)
        <section id="panel-proyek-{{ $project->id }}" data-aksen="{{ Auth::user()->nip == $tim->nip_ketua_tim ? '#ea580c' : '#64748b' }}">
            <h5>{{ $project->nama_project }}</h5>
            <div class="panel-sub">Proyek · {{ $tim->nama_tim_kerja }} · {{ $tim->tahun_kerja }}</div>
            <div class="panel-bagian">
                <h6>Ubah nama proyek</h6>
                <form method="POST" action="{{ route('assigntim.kelompok.proyek.update', $project->id) }}">
                    @csrf @method('PATCH')
                    <input type="text" name="nama_project" class="form-control form-control-sm mb-2" value="{{ $project->nama_project }}" required maxlength="255">
                    <button class="btn btn-primary btn-sm" type="submit">Simpan</button>
                </form>
            </div>
            <div class="panel-bagian">
                <h6>Tambah kegiatan utama</h6>
                <form method="POST" action="{{ route('assigntim.kelompok.kegiatan.store', $project->id) }}">
                    @csrf
                    <input type="text" name="nama_kegiatan_utama" class="form-control form-control-sm mb-2" placeholder="Nama kegiatan utama" required maxlength="255">
                    <button class="btn btn-primary btn-sm" type="submit">Tambah kegiatan</button>
                </form>
            </div>
            <div class="panel-bagian">
                <h6>Hapus proyek</h6>
                <form method="POST" action="{{ route('assigntim.kelompok.proyek.destroy', $project->id) }}"
                      onsubmit="return confirm('Hapus proyek {{ addslashes($project->nama_project) }}? {{ $project->kegiatan->count() }} kegiatan utama dan {{ $project->kegiatan->sum(fn($k) => $k->anggota->count()) }} alokasi anggota ikut terhapus.')">
                    @csrf @method('DELETE')
                    <button class="btn btn-outline-danger btn-sm" type="submit">Hapus proyek ini</button>
                    <div class="panel-sub" style="margin:8px 0 0">{{ $project->kegiatan->count() }} kegiatan utama dan {{ $project->kegiatan->sum(fn($k) => $k->anggota->count()) }} alokasi anggota ikut terhapus.</div>
                </form>
            </div>
        </section>
        @endif
        @foreach ($project->kegiatan as $kegiatan)
        <section id="panel-kegiatan-{{ $kegiatan->id }}" data-aksen="{{ Auth::user()->nip == $tim->nip_ketua_tim ? '#ea580c' : '#64748b' }}">
            <h5>{{ $kegiatan->nama_kegiatan_utama }}</h5>
            <div class="panel-sub">Kegiatan utama · {{ $project->nama_project }} · {{ $tim->nama_tim_kerja }}</div>
            <div class="panel-bagian">
                <h6>Anggota ({{ $kegiatan->anggota->count() }})</h6>
                @forelse ($kegiatan->anggota as $anggota)
                <span class="panel-chip">{{ $anggota->nama_anggota_tim ?? $anggota->anggota_nip }}
                    @if ($tim->bolehUbah)
                    <form method="POST" action="{{ route('assigntim.destroy', $anggota->id) }}"
                          onsubmit="return confirm('Hapus {{ addslashes($anggota->nama_anggota_tim ?? $anggota->anggota_nip) }} dari kegiatan {{ addslashes($kegiatan->nama_kegiatan_utama) }}?')">
                        @csrf @method('DELETE')
                        <button type="submit" title="Hapus anggota" aria-label="Hapus anggota">✕</button>
                    </form>
                    @endif
                </span>
                @empty
                <span class="pohon-label-kosong">Belum ada anggota</span>
                @endforelse
            </div>
            @if ($tim->bolehUbah)
            <div class="panel-bagian">
                <h6>Tambah anggota</h6>
                @php $nipAnggota = $kegiatan->anggota->pluck('anggota_nip'); @endphp
                <form method="POST" action="{{ route('assigntim.kelompok.anggota.bulk', $kegiatan->id) }}" data-form-checklist>
                    @csrf
                    <input type="text" class="form-control form-control-sm mb-2" placeholder="Cari nama pegawai…"
                           data-cari-checklist autocomplete="off">
                    <div class="cek-anggota-alat">
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-pilih-semua>Pilih semua</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bersihkan>Bersihkan</button>
                        <span class="terpilih" data-hitungan>0 terpilih</span>
                    </div>
                    <div class="cek-anggota-list">
                        @foreach ($candidate as $pegawai)
                        @php $sudah = $nipAnggota->contains($pegawai->nip); @endphp
                        <label class="cek-anggota-baris{{ $sudah ? ' sudah' : '' }}" data-nama="{{ strtolower($pegawai->fullname) }}">
                            <input type="checkbox" name="anggota_nips[]" value="{{ $pegawai->nip }}"
                                   {{ $sudah ? 'checked disabled' : '' }}>
                            <span>{{ $pegawai->fullname }}</span>
                            @if ($sudah)<span class="cek-anggota-label">sudah anggota</span>@endif
                        </label>
                        @endforeach
                    </div>
                    <button class="btn btn-primary btn-sm" type="submit" data-tombol-tambah disabled>Tambahkan anggota</button>
                </form>
            </div>
            <div class="panel-bagian">
                <h6>Ubah nama kegiatan</h6>
                <form method="POST" action="{{ route('assigntim.kelompok.kegiatan.update', $kegiatan->id) }}">
                    @csrf @method('PATCH')
                    <input type="text" name="nama_kegiatan_utama" class="form-control form-control-sm mb-2" value="{{ $kegiatan->nama_kegiatan_utama }}" required maxlength="255">
                    <button class="btn btn-primary btn-sm" type="submit">Simpan</button>
                </form>
            </div>
            <div class="panel-bagian">
                <h6>Hapus kegiatan</h6>
                <form method="POST" action="{{ route('assigntim.kelompok.kegiatan.destroy', $kegiatan->id) }}"
                      onsubmit="return confirm('Hapus kegiatan utama {{ addslashes($kegiatan->nama_kegiatan_utama) }}? {{ $kegiatan->anggota->count() }} alokasi anggota ikut terhapus.')">
                    @csrf @method('DELETE')
                    <button class="btn btn-outline-danger btn-sm" type="submit">Hapus kegiatan ini</button>
                    <div class="panel-sub" style="margin:8px 0 0">{{ $kegiatan->anggota->count() }} alokasi anggota ikut terhapus.</div>
                </form>
            </div>
            @endif
        </section>
        @endforeach
    @endforeach
@endforeach
</div>

@endsection

@push('scripts')
<script>
(function () {
    var panel = document.getElementById('panel-kelola');
    var latar = document.getElementById('panel-latar');
    var isiPanel = document.getElementById('panel-isi');
    var sumber = document.getElementById('panel-sumber');
    var terbuka = null;

    function tutupPanel() {
        if (terbuka) sumber.appendChild(terbuka);
        terbuka = null;
        panel.style.display = 'none';
        latar.style.display = 'none';
    }
    function bukaPanel(id) {
        var seksi = document.getElementById(id);
        if (!seksi) return;
        if (terbuka && terbuka !== seksi) sumber.appendChild(terbuka);
        isiPanel.appendChild(seksi);
        terbuka = seksi;
        panel.style.setProperty('--aksen-panel', seksi.getAttribute('data-aksen') || '#2563eb');
        panel.style.display = 'block';
        latar.style.display = 'block';
        panel.scrollTop = 0;
    }
    document.querySelectorAll('[data-buka-panel]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            e.stopPropagation();
            bukaPanel(el.getAttribute('data-buka-panel'));
        });
    });
    document.getElementById('panel-tutup').addEventListener('click', tutupPanel);
    latar.addEventListener('click', tutupPanel);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') tutupPanel(); });

    document.querySelectorAll('[data-toggle-kartu]').forEach(function (kepala) {
        kepala.addEventListener('click', function () {
            var isi = kepala.parentElement.querySelector('.pohon-isi');
            var panah = kepala.querySelector('[data-panah]');
            var buka = isi.style.display === 'none';
            isi.style.display = buka ? '' : 'none';
            if (panah) panah.textContent = buka ? '▾' : '▸';
        });
    });
    document.querySelectorAll('[data-toggle-proyek]').forEach(function (kepala) {
        kepala.addEventListener('click', function () {
            var cabang = kepala.parentElement.querySelector('.pohon-cabang');
            var panah = kepala.querySelector('[data-panah-proyek]');
            var buka = cabang.style.display === 'none';
            cabang.style.display = buka ? '' : 'none';
            kepala.parentElement.classList.toggle('terbuka', buka);
            if (panah) panah.textContent = buka ? '▾' : '▸';
        });
    });
    document.querySelectorAll('[data-form-checklist]').forEach(function (form) {
        var kotak = form.querySelectorAll('input[type="checkbox"]:not(:disabled)');
        var hitungan = form.querySelector('[data-hitungan]');
        var tombol = form.querySelector('[data-tombol-tambah]');
        function segarkanHitungan() {
            var n = form.querySelectorAll('input[type="checkbox"]:checked:not(:disabled)').length;
            hitungan.textContent = n + ' terpilih';
            tombol.disabled = n === 0;
            tombol.textContent = n === 0 ? 'Tambahkan anggota' : 'Tambahkan ' + n + ' anggota';
        }
        kotak.forEach(function (cb) { cb.addEventListener('change', segarkanHitungan); });
        form.querySelector('[data-pilih-semua]').addEventListener('click', function () {
            kotak.forEach(function (cb) {
                if (cb.closest('.cek-anggota-baris').style.display !== 'none') cb.checked = true;
            });
            segarkanHitungan();
        });
        form.querySelector('[data-bersihkan]').addEventListener('click', function () {
            kotak.forEach(function (cb) { cb.checked = false; });
            segarkanHitungan();
        });
        form.querySelector('[data-cari-checklist]').addEventListener('input', function () {
            var q = this.value.trim().toLowerCase();
            form.querySelectorAll('.cek-anggota-baris').forEach(function (baris) {
                baris.style.display = (q === '' || baris.getAttribute('data-nama').indexOf(q) !== -1) ? '' : 'none';
            });
        });
        segarkanHitungan();
    });

    function aturSemua(buka) {
        document.querySelectorAll('.pohon-kartu').forEach(function (kartu) {
            kartu.querySelector('.pohon-isi').style.display = buka ? '' : 'none';
            var panah = kartu.querySelector('[data-panah]');
            if (panah) panah.textContent = buka ? '▾' : '▸';
            kartu.querySelectorAll('.pohon-proyek').forEach(function (proyek) {
                proyek.querySelector('.pohon-cabang').style.display = buka ? '' : 'none';
                proyek.classList.toggle('terbuka', buka);
                var panahP = proyek.querySelector('[data-panah-proyek]');
                if (panahP) panahP.textContent = buka ? '▾' : '▸';
            });
        });
    }
    document.getElementById('pohon-buka-semua').addEventListener('click', function () { aturSemua(true); });
    document.getElementById('pohon-tutup-semua').addEventListener('click', function () { aturSemua(false); });

    var kotakCari = document.getElementById('pohon-cari');
    var tombolKosong = document.getElementById('pohon-saring-kosong');
    var pilihanPeran = document.getElementById('pohon-peran');
    var saringKosong = false;
    var saringPeran = 'semua';

    function segarkan() {
        var q = kotakCari ? kotakCari.value.trim().toLowerCase() : '';
        var aktif = q !== '' || saringKosong;
        var adaYangTampil = false;
        document.querySelectorAll('.pohon-kartu').forEach(function (kartu) {
            var cocokKartu = q !== '' && kartu.getAttribute('data-cari').indexOf(q) !== -1;
            var adaDiDalam = false;
            kartu.querySelectorAll('.pohon-proyek').forEach(function (proyek) {
                var cocokProyek = q !== '' && proyek.getAttribute('data-cari').indexOf(q) !== -1;
                var adaKegiatan = false;
                proyek.querySelectorAll('.pohon-kegiatan').forEach(function (kegiatan) {
                    var cocokCari = q === '' || cocokKartu || cocokProyek
                        || kegiatan.getAttribute('data-cari').indexOf(q) !== -1;
                    var cocokKosong = !saringKosong || kegiatan.getAttribute('data-kosong') === '1';
                    var tampil = cocokCari && cocokKosong;
                    kegiatan.style.display = tampil ? '' : 'none';
                    if (tampil) adaKegiatan = true;
                });
                proyek.style.display = adaKegiatan ? '' : 'none';
                if (adaKegiatan) {
                    adaDiDalam = true;
                    if (aktif) {
                        proyek.querySelector('.pohon-cabang').style.display = '';
                        proyek.classList.add('terbuka');
                        var panahP = proyek.querySelector('[data-panah-proyek]');
                        if (panahP) panahP.textContent = '▾';
                    }
                }
            });
            var cocokPeran = saringPeran === 'semua'
                || (saringPeran === 'saya' && kartu.getAttribute('data-tim-saya') === '1')
                || (saringPeran === 'ketua' && kartu.getAttribute('data-saya-ketua') === '1')
                || (saringPeran === 'anggota' && kartu.getAttribute('data-saya-anggota') === '1');
            var tampilKartu = cocokPeran && (adaDiDalam || (!saringKosong && (q === '' || cocokKartu)));
            kartu.style.display = tampilKartu ? '' : 'none';
            if (tampilKartu) {
                adaYangTampil = true;
                if (aktif) {
                    kartu.querySelector('.pohon-isi').style.display = '';
                    var panah = kartu.querySelector('[data-panah]');
                    if (panah) panah.textContent = '▾';
                }
            }
        });
        document.getElementById('pohon-kosong').style.display = adaYangTampil ? 'none' : '';
    }
    if (kotakCari) kotakCari.addEventListener('input', segarkan);
    function alihSaringKosong() {
        saringKosong = !saringKosong;
        if (tombolKosong) {
            tombolKosong.classList.toggle('pohon-saring-aktif', saringKosong);
            tombolKosong.setAttribute('aria-pressed', saringKosong ? 'true' : 'false');
        }
        var ringkas = document.getElementById('ringkas-kosong');
        if (ringkas) {
            ringkas.classList.toggle('pohon-saring-aktif', saringKosong);
            ringkas.setAttribute('aria-pressed', saringKosong ? 'true' : 'false');
        }
        segarkan();
    }
    if (tombolKosong) tombolKosong.addEventListener('click', alihSaringKosong);
    document.getElementById('ringkas-kosong').addEventListener('click', alihSaringKosong);
    if (pilihanPeran) pilihanPeran.addEventListener('change', function () {
        saringPeran = pilihanPeran.value;
        pilihanPeran.classList.toggle('pohon-saring-aktif', saringPeran !== 'semua');
        segarkan();
    });
})();
</script>
@endpush
