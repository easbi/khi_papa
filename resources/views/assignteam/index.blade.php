@extends('layouts.template')
@section('content')

<div class="page-header row no-gutters py-4">
    <div class="col-12 col-sm-4 text-center text-sm-left mb-0">
        <span class="text-uppercase page-subtitle">Alokasi Tim</span>
        <h3 class="page-title">BPS Kota Padang Panjang</h3>
    </div>
</div>

<style>
    .alokasi-kartu { border: 1px solid #e1e5eb; border-radius: 12px; background: #fff; margin-bottom: 12px; }
    .alokasi-kepala { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; padding: 14px 16px; cursor: pointer; flex-wrap: wrap; }
    .alokasi-judul { font-weight: 700; font-size: 15px; }
    .alokasi-sub { color: #868e96; font-size: 12px; margin-top: 2px; }
    .alokasi-isi { padding: 0 16px 14px; }
    .alokasi-proyek { border-left: 3px solid #17c671; padding: 2px 0 2px 12px; margin: 12px 0; }
    .alokasi-baris { display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap; }
    .alokasi-proyek-nama { font-weight: 600; }
    .alokasi-kegiatan-nama { font-size: 14px; margin: 10px 0 4px; }
    .alokasi-aksi { font-size: 12px; white-space: nowrap; }
    .alokasi-aksi button, .alokasi-aksi a { background: none; border: none; padding: 0 2px; color: #007bff; cursor: pointer; font-size: 12px; }
    .alokasi-aksi .bahaya { color: #c4183c; }
    .alokasi-chips { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }
    .alokasi-chip { display: inline-flex; align-items: center; gap: 4px; background: #f5f6f8; border: 1px solid #e1e5eb; border-radius: 999px; padding: 3px 6px 3px 10px; font-size: 12px; }
    .alokasi-chip form { display: inline; margin: 0; }
    .alokasi-chip button { background: none; border: none; color: #868e96; cursor: pointer; padding: 0 4px; font-size: 12px; }
    .alokasi-tambah { display: inline-block; border: 1px dashed #c3cad4; border-radius: 999px; padding: 3px 12px; font-size: 12px; color: #007bff; background: none; cursor: pointer; margin-top: 8px; }
    .alokasi-form { border: 1px solid #e1e5eb; border-radius: 10px; padding: 10px; margin-top: 8px; background: #fbfcfd; }
    .alokasi-form .form-control { max-width: 420px; }
    .alokasi-tahun { font-size: 11px; border: 1px solid #e1e5eb; border-radius: 999px; padding: 2px 8px; color: #868e96; white-space: nowrap; }
</style>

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
            <input type="search" id="alokasi-cari" class="form-control form-control-sm mb-1" style="min-width:220px"
                   placeholder="Cari tim, proyek, kegiatan, atau nama anggota…">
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
@endphp
<div class="alokasi-kartu" data-cari="{{ strtolower($tim->nama_tim_kerja . ' ' . $tim->nama_ketua_tim) }}">
    <div class="alokasi-kepala" data-toggle-kartu>
        <div>
            <div class="alokasi-judul">{{ $tim->nama_tim_kerja }}</div>
            <div class="alokasi-sub">Ketua: {{ $tim->nama_ketua_tim ?? '-' }} · {{ $tim->projects->count() }} proyek · {{ $tim->jumlahKegiatan }} kegiatan utama · {{ $tim->jumlahAnggota }} anggota</div>
        </div>
        <span class="alokasi-tahun">{{ $tim->tahun_kerja }} <span data-panah>{{ $bukaAwal ? '▾' : '▸' }}</span></span>
    </div>
    <div class="alokasi-isi" @if(!$bukaAwal) style="display:none" @endif>
        @if ($tim->bolehUbah)
        <div class="alokasi-aksi mb-1">
            <button type="button" data-toggle-form="ubah-tim-{{ $tim->id }}">Ubah nama tim</button>
        </div>
        <form id="ubah-tim-{{ $tim->id }}" class="alokasi-form" style="display:none" method="POST"
              action="{{ route('assigntim.kelompok.tim.update', $tim->id) }}">
            @csrf @method('PATCH')
            <input type="text" name="nama_tim_kerja" class="form-control form-control-sm mb-2" value="{{ $tim->nama_tim_kerja }}" required maxlength="255">
            <button class="btn btn-primary btn-sm" type="submit">Simpan</button>
            <button class="btn btn-outline-secondary btn-sm" type="button" data-toggle-form="ubah-tim-{{ $tim->id }}">Batal</button>
        </form>
        @endif

        @foreach ($tim->projects as $project)
        <div class="alokasi-proyek" data-cari="{{ strtolower($project->nama_project) }}">
            <div class="alokasi-baris">
                <div class="alokasi-proyek-nama">{{ $project->nama_project }}</div>
                @if ($tim->bolehUbah)
                <span class="alokasi-aksi">
                    <button type="button" data-toggle-form="ubah-proyek-{{ $project->id }}">Ubah</button>
                    <form method="POST" action="{{ route('assigntim.kelompok.proyek.destroy', $project->id) }}" style="display:inline"
                          onsubmit="return confirm('Hapus proyek {{ addslashes($project->nama_project) }}? {{ $project->kegiatan->count() }} kegiatan utama dan {{ $project->kegiatan->sum(fn($k) => $k->anggota->count()) }} alokasi anggota di bawahnya ikut terhapus.')">
                        @csrf @method('DELETE')
                        <button type="submit" class="bahaya">Hapus</button>
                    </form>
                </span>
                @endif
            </div>
            @if ($tim->bolehUbah)
            <form id="ubah-proyek-{{ $project->id }}" class="alokasi-form" style="display:none" method="POST"
                  action="{{ route('assigntim.kelompok.proyek.update', $project->id) }}">
                @csrf @method('PATCH')
                <input type="text" name="nama_project" class="form-control form-control-sm mb-2" value="{{ $project->nama_project }}" required maxlength="255">
                <button class="btn btn-primary btn-sm" type="submit">Simpan</button>
                <button class="btn btn-outline-secondary btn-sm" type="button" data-toggle-form="ubah-proyek-{{ $project->id }}">Batal</button>
            </form>
            @endif

            @foreach ($project->kegiatan as $kegiatan)
            <div data-cari="{{ strtolower($kegiatan->nama_kegiatan_utama . ' ' . $kegiatan->anggota->pluck('nama_anggota_tim')->implode(' ')) }}">
                <div class="alokasi-baris">
                    <div class="alokasi-kegiatan-nama">{{ $kegiatan->nama_kegiatan_utama }}</div>
                    @if ($tim->bolehUbah)
                    <span class="alokasi-aksi">
                        <button type="button" data-toggle-form="ubah-kegiatan-{{ $kegiatan->id }}">Ubah</button>
                        <form method="POST" action="{{ route('assigntim.kelompok.kegiatan.destroy', $kegiatan->id) }}" style="display:inline"
                              onsubmit="return confirm('Hapus kegiatan utama {{ addslashes($kegiatan->nama_kegiatan_utama) }}? {{ $kegiatan->anggota->count() }} alokasi anggota di bawahnya ikut terhapus.')">
                            @csrf @method('DELETE')
                            <button type="submit" class="bahaya">Hapus</button>
                        </form>
                    </span>
                    @endif
                </div>
                @if ($tim->bolehUbah)
                <form id="ubah-kegiatan-{{ $kegiatan->id }}" class="alokasi-form" style="display:none" method="POST"
                      action="{{ route('assigntim.kelompok.kegiatan.update', $kegiatan->id) }}">
                    @csrf @method('PATCH')
                    <input type="text" name="nama_kegiatan_utama" class="form-control form-control-sm mb-2" value="{{ $kegiatan->nama_kegiatan_utama }}" required maxlength="255">
                    <button class="btn btn-primary btn-sm" type="submit">Simpan</button>
                    <button class="btn btn-outline-secondary btn-sm" type="button" data-toggle-form="ubah-kegiatan-{{ $kegiatan->id }}">Batal</button>
                </form>
                @endif
                <div class="alokasi-chips">
                    @foreach ($kegiatan->anggota as $anggota)
                    <span class="alokasi-chip">{{ $anggota->nama_anggota_tim ?? $anggota->anggota_nip }}
                        @if ($tim->bolehUbah)
                        <form method="POST" action="{{ route('assigntim.destroy', $anggota->id) }}"
                              onsubmit="return confirm('Hapus {{ addslashes($anggota->nama_anggota_tim ?? $anggota->anggota_nip) }} dari kegiatan ini?')">
                            @csrf @method('DELETE')
                            <button type="submit" title="Hapus anggota" aria-label="Hapus anggota">✕</button>
                        </form>
                        @endif
                    </span>
                    @endforeach
                    @if ($kegiatan->anggota->isEmpty())
                    <span class="text-muted" style="font-size:12px">Belum ada anggota</span>
                    @endif
                </div>
                @if ($tim->bolehUbah)
                <button type="button" class="alokasi-tambah" data-toggle-form="tambah-anggota-{{ $kegiatan->id }}">+ Tambah anggota</button>
                <form id="tambah-anggota-{{ $kegiatan->id }}" class="alokasi-form" style="display:none" method="POST"
                      action="{{ route('assigntim.kelompok.anggota.store', $kegiatan->id) }}">
                    @csrf
                    <label style="font-size:12px">Tambah anggota ke kegiatan ini</label>
                    <input type="text" class="form-control form-control-sm mb-2" list="daftar-pegawai"
                           placeholder="Ketik nama pegawai…" data-pilih-pegawai="nip-anggota-{{ $kegiatan->id }}" autocomplete="off">
                    <input type="hidden" name="anggota_nip" id="nip-anggota-{{ $kegiatan->id }}" required>
                    <button class="btn btn-primary btn-sm" type="submit">Simpan</button>
                    <button class="btn btn-outline-secondary btn-sm" type="button" data-toggle-form="tambah-anggota-{{ $kegiatan->id }}">Batal</button>
                </form>
                @endif
            </div>
            @endforeach

            @if ($tim->bolehUbah)
            <div>
                <button type="button" class="alokasi-tambah" data-toggle-form="tambah-kegiatan-{{ $project->id }}">+ Kegiatan utama di proyek ini</button>
                <form id="tambah-kegiatan-{{ $project->id }}" class="alokasi-form" style="display:none" method="POST"
                      action="{{ route('assigntim.kelompok.kegiatan.store', $project->id) }}">
                    @csrf
                    <input type="text" name="nama_kegiatan_utama" class="form-control form-control-sm mb-2" placeholder="Nama kegiatan utama" required maxlength="255">
                    <button class="btn btn-primary btn-sm" type="submit">Simpan</button>
                    <button class="btn btn-outline-secondary btn-sm" type="button" data-toggle-form="tambah-kegiatan-{{ $project->id }}">Batal</button>
                </form>
            </div>
            @endif
        </div>
        @endforeach

        @if ($tim->bolehUbah)
        <button type="button" class="alokasi-tambah" data-toggle-form="tambah-proyek-{{ $tim->id }}">+ Proyek di tim ini</button>
        <form id="tambah-proyek-{{ $tim->id }}" class="alokasi-form" style="display:none" method="POST"
              action="{{ route('assigntim.kelompok.proyek.store', $tim->id) }}">
            @csrf
            <input type="text" name="nama_project" class="form-control form-control-sm mb-2" placeholder="Nama proyek" required maxlength="255">
            <button class="btn btn-primary btn-sm" type="submit">Simpan</button>
            <button class="btn btn-outline-secondary btn-sm" type="button" data-toggle-form="tambah-proyek-{{ $tim->id }}">Batal</button>
        </form>
        @endif
    </div>
</div>
@empty
<div class="alert alert-info">Belum ada tim kerja pada tahun {{ $tahun }}.</div>
@endforelse

<datalist id="daftar-pegawai">
    @foreach ($candidate as $pegawai)
    <option value="{{ $pegawai->fullname }}" data-nip="{{ $pegawai->nip }}"></option>
    @endforeach
</datalist>
<div id="alokasi-kosong" class="alert alert-info" style="display:none">Tidak ada yang cocok dengan pencarian.</div>

@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-toggle-kartu]').forEach(function (kepala) {
    kepala.addEventListener('click', function () {
        var isi = kepala.parentElement.querySelector('.alokasi-isi');
        var panah = kepala.querySelector('[data-panah]');
        var buka = isi.style.display === 'none';
        isi.style.display = buka ? '' : 'none';
        if (panah) panah.textContent = buka ? '▾' : '▸';
    });
});
document.querySelectorAll('[data-toggle-form]').forEach(function (tombol) {
    tombol.addEventListener('click', function (e) {
        e.stopPropagation();
        var form = document.getElementById(tombol.getAttribute('data-toggle-form'));
        if (form) form.style.display = form.style.display === 'none' ? '' : 'none';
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
var kotakCari = document.getElementById('alokasi-cari');
if (kotakCari) kotakCari.addEventListener('input', function () {
    var q = kotakCari.value.trim().toLowerCase();
    var adaYangTampil = false;
    document.querySelectorAll('.alokasi-kartu').forEach(function (kartu) {
        var cocokKartu = !q || kartu.getAttribute('data-cari').indexOf(q) !== -1;
        var adaCocokDiDalam = false;
        kartu.querySelectorAll('.alokasi-proyek').forEach(function (proyek) {
            var cocokProyek = !q || proyek.getAttribute('data-cari').indexOf(q) !== -1;
            var adaKegiatan = false;
            proyek.querySelectorAll('[data-cari]').forEach(function (kegiatan) {
                var tampil = !q || cocokKartu || cocokProyek || kegiatan.getAttribute('data-cari').indexOf(q) !== -1;
                kegiatan.style.display = tampil ? '' : 'none';
                if (tampil) adaKegiatan = true;
            });
            var tampilProyek = !q || cocokKartu || cocokProyek || adaKegiatan;
            proyek.style.display = tampilProyek ? '' : 'none';
            if (tampilProyek) adaCocokDiDalam = true;
        });
        var tampilKartu = !q || cocokKartu || adaCocokDiDalam;
        kartu.style.display = tampilKartu ? '' : 'none';
        if (tampilKartu) {
            adaYangTampil = true;
            if (q) {
                kartu.querySelector('.alokasi-isi').style.display = '';
                var panah = kartu.querySelector('[data-panah]');
                if (panah) panah.textContent = '▾';
            }
        }
    });
    document.getElementById('alokasi-kosong').style.display = adaYangTampil ? 'none' : '';
});
</script>
@endpush
