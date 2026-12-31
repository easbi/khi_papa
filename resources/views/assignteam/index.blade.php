@extends('layouts.template')
@section('content')

<div class="page-header row no-gutters py-4">
    <div class="col-12 col-sm-4 text-center text-sm-left mb-0">
        <span class="text-uppercase page-subtitle">Alokasi Tim</span>
        <h3 class="page-title">BPS Kota Padang Panjang</h3>
    </div>
</div>

<style>
    .pohon-kartu { border: 1px solid #e1e5eb; border-radius: 12px; background: #fff; margin-bottom: 12px; }
    .pohon-kepala { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; padding: 14px 16px; cursor: pointer; }
    .pohon-judul { font-weight: 700; font-size: 17px; }
    .pohon-sub { color: #868e96; font-size: 13px; margin-top: 2px; }
    .pohon-isi { padding: 0 16px 10px; }
    .pohon-proyek { border-top: 1px solid #eef0f3; }
    .pohon-proyek-kepala { display: flex; align-items: center; gap: 8px; padding: 10px 2px; cursor: pointer; }
    .pohon-proyek-nama { font-weight: 600; font-size: 16px; }
    .pohon-hitung { color: #868e96; font-size: 13px; white-space: nowrap; }
    .pohon-panah { color: #868e96; font-size: 13px; width: 14px; text-align: center; flex: none; }
    .pohon-cabang { margin-left: 7px; border-left: 2px solid #dfe4ea; padding-left: 16px; }
    .pohon-kegiatan { position: relative; display: flex; align-items: center; gap: 8px; padding: 8px 2px; cursor: pointer; border-radius: 8px; }
    .pohon-kegiatan:hover { background: #f7f9fb; }
    .pohon-kegiatan::before { content: ''; position: absolute; left: -16px; top: 50%; width: 12px; border-top: 2px solid #dfe4ea; }
    .pohon-kegiatan-nama { font-size: 16px; flex: 1; min-width: 0; }
    .pohon-ringkas { color: #5a6169; font-size: 13px; white-space: nowrap; }
    .pohon-label-kosong { background: #fff3e0; color: #b35c00; border: 1px solid #ffcc80; border-radius: 999px; padding: 1px 8px; font-size: 12px; font-weight: 600; white-space: nowrap; }
    .pohon-titik { background: none; border: none; color: #868e96; cursor: pointer; font-size: 20px; line-height: 1; padding: 4px 8px; border-radius: 8px; flex: none; }
    .pohon-titik:hover { background: #eef0f3; color: #3d5170; }
    .pohon-tahun { font-size: 12px; border: 1px solid #e1e5eb; border-radius: 999px; padding: 2px 8px; color: #868e96; white-space: nowrap; }
    .pohon-saring-aktif { background: #fff3e0 !important; border-color: #ffcc80 !important; color: #b35c00 !important; font-weight: 600; }
    .ringkas-baris { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; }
    .ringkas-kartu { flex: 1 1 120px; border: 1px solid #e1e5eb; border-radius: 12px; background: #fff; padding: 10px 14px; text-align: left; }
    button.ringkas-kartu { cursor: pointer; font: inherit; }
    button.ringkas-kartu:hover { border-color: #c3cad4; }
    .ringkas-angka { font-size: 22px; font-weight: 700; line-height: 1.1; }
    .ringkas-label { color: #868e96; font-size: 13px; margin-top: 2px; }
    .ringkas-perhatian { background: #fff8ef; border-color: #ffcc80; }
    .ringkas-perhatian .ringkas-angka { color: #b35c00; }
    .pohon-kendali { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 12px; }
    /* Panel kelola */
    .panel-latar { display: none; position: fixed; inset: 0; background: rgba(30, 41, 59, .45); z-index: 1040; }
    .panel-kelola { display: none; position: fixed; z-index: 1050; background: #fff; overflow-y: auto;
        top: 0; right: 0; height: 100%; width: min(420px, 100vw); box-shadow: -4px 0 24px rgba(0,0,0,.18); padding: 18px; }
    .panel-kelola h5 { font-size: 18px; font-weight: 700; margin: 0 32px 2px 0; }
    .panel-sub { color: #868e96; font-size: 13px; margin-bottom: 14px; }
    .panel-tutup { position: absolute; top: 12px; right: 12px; background: none; border: none; font-size: 22px; color: #868e96; cursor: pointer; }
    .panel-bagian { border-top: 1px solid #eef0f3; padding: 14px 0; }
    .panel-bagian h6 { font-size: 13px; text-transform: uppercase; letter-spacing: .04em; color: #868e96; margin-bottom: 10px; }
    .panel-chip { display: inline-flex; align-items: center; gap: 4px; background: #f5f6f8; border: 1px solid #e1e5eb; border-radius: 999px; padding: 3px 6px 3px 10px; font-size: 13px; margin: 0 4px 6px 0; }
    .panel-chip form { display: inline; margin: 0; }
    .panel-chip button { background: none; border: none; color: #868e96; cursor: pointer; padding: 0 4px; font-size: 13px; }
    .panel-bahaya { color: #c4183c; }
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

<div class="ringkas-baris" aria-label="Ringkasan alokasi tahun {{ $tahun }}">
    <div class="ringkas-kartu"><div class="ringkas-angka">{{ $tims->count() }}</div><div class="ringkas-label">Tim kerja</div></div>
    <div class="ringkas-kartu"><div class="ringkas-angka">{{ $totalProyek }}</div><div class="ringkas-label">Proyek</div></div>
    <div class="ringkas-kartu"><div class="ringkas-angka">{{ $totalKegiatan }}</div><div class="ringkas-label">Kegiatan utama</div></div>
    <button type="button" id="ringkas-kosong" class="ringkas-kartu {{ $totalKosong > 0 ? 'ringkas-perhatian' : '' }}"
            title="Saring kegiatan yang belum ada anggota">
        <div class="ringkas-angka">{{ $totalKosong }}</div><div class="ringkas-label">Kegiatan belum ada anggota</div>
    </button>
    <button type="button" id="ringkas-belum" class="ringkas-kartu {{ $pegawaiBelumTeralokasi->isNotEmpty() ? 'ringkas-perhatian' : '' }}"
            data-buka-panel="panel-belum-teralokasi" title="Lihat nama pegawai yang belum teralokasi">
        <div class="ringkas-angka">{{ $pegawaiBelumTeralokasi->count() }}</div><div class="ringkas-label">Pegawai belum teralokasi</div>
    </button>
</div>
<div class="pohon-kendali">
    <button type="button" id="pohon-buka-semua" class="btn btn-outline-secondary btn-sm">Buka semua</button>
    <button type="button" id="pohon-tutup-semua" class="btn btn-outline-secondary btn-sm">Tutup semua</button>
    <button type="button" id="pohon-tim-saya" class="btn btn-outline-secondary btn-sm" aria-pressed="false">Tim saya</button>
</div>

<div class="row mb-3 align-items-center">
    <div class="col-12 col-md-7 mb-2 mb-md-0">
        @php $currentYear = date('Y'); @endphp
        <form method="GET" action="{{ route('assigntim.index') }}" class="form-inline flex-wrap">
            <div class="input-group input-group-sm mr-2 mb-1">
                <select name="tahun" class="form-control form-control-sm">
                    @for($y = $currentYear - 5; $y <= $currentYear + 1; $y++)
                        <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
                <div class="input-group-append">
                    <button class="btn btn-secondary btn-sm" type="submit">Filter</button>
                    <a href="{{ route('assigntim.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </div>
            <input type="search" id="pohon-cari" class="form-control form-control-sm mb-1 mr-2" style="min-width:220px"
                   placeholder="Cari tim, proyek, kegiatan, atau nama anggota…">
            @if ($totalKosong > 0)
            <button type="button" id="pohon-saring-kosong" class="btn btn-outline-secondary btn-sm mb-1">
                Belum ada anggota: {{ $totalKosong }}
            </button>
            @endif
        </form>
    </div>
    <div class="col-12 col-md-5 text-md-right">
        <a href="{{ route('assigntim.create') }}" class="btn btn-primary btn-sm mr-2">Alokasikan Anggota Tim</a>
        <a href="{{ route('assigntim.export.excel') }}" class="btn btn-warning btn-sm">Unduh Data</a>
    </div>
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

@forelse ($tims as $tim)
@php
    $bukaAwal = Auth::user()->nip == $tim->nip_ketua_tim || (Auth::user()->id == 1 && $loop->first);
    $kosongTim = 0;
    $timSaya = Auth::user()->nip == $tim->nip_ketua_tim;
    foreach ($tim->projects as $p) {
        foreach ($p->kegiatan as $k) {
            if ($k->anggota->isEmpty()) $kosongTim++;
            if (!$timSaya && $k->anggota->contains(fn($a) => $a->anggota_nip == Auth::user()->nip)) $timSaya = true;
        }
    }
@endphp
<div class="pohon-kartu" data-tim-saya="{{ $timSaya ? '1' : '0' }}" data-cari="{{ strtolower($tim->nama_tim_kerja . ' ' . $tim->nama_ketua_tim) }}">
    <div class="pohon-kepala" data-toggle-kartu>
        <div style="flex:1;min-width:0">
            <div class="pohon-judul">{{ $tim->nama_tim_kerja }}</div>
            <div class="pohon-sub">Ketua: {{ $tim->nama_ketua_tim ?? '-' }} · {{ $tim->projects->count() }} proyek · {{ $tim->jumlahKegiatan }} kegiatan utama · {{ $tim->jumlahAnggota }} orang</div>
        </div>
        @if ($kosongTim > 0)
        <span class="pohon-label-kosong">{{ $kosongTim }} belum ada anggota</span>
        @endif
        <span class="pohon-tahun">{{ $tim->tahun_kerja }} <span data-panah>{{ $bukaAwal ? '▾' : '▸' }}</span></span>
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
                <span class="pohon-label-kosong">Belum ada anggota: {{ $kosongProyek }}</span>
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
    <section id="panel-belum-teralokasi">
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
    <section id="panel-tim-{{ $tim->id }}">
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
        <section id="panel-proyek-{{ $project->id }}">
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
        <section id="panel-kegiatan-{{ $kegiatan->id }}">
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
                <form method="POST" action="{{ route('assigntim.kelompok.anggota.store', $kegiatan->id) }}">
                    @csrf
                    <input type="text" class="form-control form-control-sm mb-2" list="daftar-pegawai"
                           placeholder="Ketik nama pegawai…" data-pilih-pegawai="nip-anggota-{{ $kegiatan->id }}" autocomplete="off">
                    <input type="hidden" name="anggota_nip" id="nip-anggota-{{ $kegiatan->id }}" required>
                    <button class="btn btn-primary btn-sm" type="submit">Tambah anggota</button>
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

<datalist id="daftar-pegawai">
    @foreach ($candidate as $pegawai)
    <option value="{{ $pegawai->fullname }}" data-nip="{{ $pegawai->nip }}"></option>
    @endforeach
</datalist>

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
            if (panah) panah.textContent = buka ? '▾' : '▸';
        });
    });
    document.querySelectorAll('[data-pilih-pegawai]').forEach(function (input) {
        input.addEventListener('input', function () {
            var tersembunyi = document.getElementById(input.getAttribute('data-pilih-pegawai'));
            var cocok = Array.prototype.find.call(document.querySelectorAll('#daftar-pegawai option'),
                function (o) { return o.value === input.value; });
            tersembunyi.value = cocok ? cocok.getAttribute('data-nip') : '';
        });
    });

    function aturSemua(buka) {
        document.querySelectorAll('.pohon-kartu').forEach(function (kartu) {
            kartu.querySelector('.pohon-isi').style.display = buka ? '' : 'none';
            var panah = kartu.querySelector('[data-panah]');
            if (panah) panah.textContent = buka ? '▾' : '▸';
            kartu.querySelectorAll('.pohon-proyek').forEach(function (proyek) {
                proyek.querySelector('.pohon-cabang').style.display = buka ? '' : 'none';
                var panahP = proyek.querySelector('[data-panah-proyek]');
                if (panahP) panahP.textContent = buka ? '▾' : '▸';
            });
        });
    }
    document.getElementById('pohon-buka-semua').addEventListener('click', function () { aturSemua(true); });
    document.getElementById('pohon-tutup-semua').addEventListener('click', function () { aturSemua(false); });

    var kotakCari = document.getElementById('pohon-cari');
    var tombolKosong = document.getElementById('pohon-saring-kosong');
    var tombolTimSaya = document.getElementById('pohon-tim-saya');
    var saringKosong = false;
    var saringTimSaya = false;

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
                        var panahP = proyek.querySelector('[data-panah-proyek]');
                        if (panahP) panahP.textContent = '▾';
                    }
                }
            });
            var cocokTimSaya = !saringTimSaya || kartu.getAttribute('data-tim-saya') === '1';
            var tampilKartu = cocokTimSaya && (adaDiDalam || (!saringKosong && (q === '' || cocokKartu)));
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
        if (tombolKosong) tombolKosong.classList.toggle('pohon-saring-aktif', saringKosong);
        var ringkas = document.getElementById('ringkas-kosong');
        if (ringkas) ringkas.classList.toggle('pohon-saring-aktif', saringKosong);
        segarkan();
    }
    if (tombolKosong) tombolKosong.addEventListener('click', alihSaringKosong);
    document.getElementById('ringkas-kosong').addEventListener('click', alihSaringKosong);
    tombolTimSaya.addEventListener('click', function () {
        saringTimSaya = !saringTimSaya;
        tombolTimSaya.classList.toggle('pohon-saring-aktif', saringTimSaya);
        tombolTimSaya.setAttribute('aria-pressed', saringTimSaya ? 'true' : 'false');
        segarkan();
    });
})();
</script>
@endpush
