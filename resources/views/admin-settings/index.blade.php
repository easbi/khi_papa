@extends('layouts.template')

@section('content')
<div class="page-header row no-gutters py-4">
    <div class="col-12 col-sm-6 text-center text-sm-left mb-0">
        <span class="text-uppercase page-subtitle">Khusus Admin</span>
        <h3 class="page-title">Pengaturan Admin</h3>
    </div>
</div>

@if (session('status'))
    <div class="alert alert-success" role="alert">{{ session('status') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
@endif

<div class="row">
    <div class="col-lg-8 col-md-12">
        <div class="card card-small mb-4">
            <div class="card-header border-bottom">
                <h6 class="m-0">Pendaftaran Tim Kerja Tahun Berikutnya</h6>
            </div>
            <div class="card-body">
                <p>
                    Status sekarang: pendaftaran tim kerja tahun <strong>{{ $tahunBerjalan + 1 }}</strong>
                    @if ($terbuka)
                        <span class="badge badge-success">terbuka</span>
                    @else
                        <span class="badge badge-secondary">tertutup</span>
                    @endif
                    <br>
                    <small class="text-muted">
                        Tahun berjalan {{ $tahunBerjalan }} selalu bisa didaftarkan.
                        Pengaturan ini hanya mengatur tahun berikutnya; tim tahun berikutnya yang
                        sudah terdaftar tetap bisa dilihat dan dilanjutkan (proyek, kegiatan utama, alokasi).
                    </small>
                </p>

                @unless ($tabelSiap)
                    <div class="alert alert-warning" role="alert">
                        Tabel pengaturan belum ada di server. Jalankan migrasi dulu, setelah itu
                        pengaturan bisa disimpan. Selama belum termigrasi, pendaftaran tahun
                        berikutnya tetap selalu dibuka seperti sebelumnya.
                    </div>
                @endunless

                <form method="POST" action="{{ route('admin-settings.update') }}">
                    @csrf
                    @method('PUT')
                    <div class="form-group">
                        <div class="custom-control custom-radio mb-2">
                            <input class="custom-control-input" type="radio" id="mode-selalu"
                                name="pendaftaran_tahun_berikutnya" value="selalu"
                                {{ old('pendaftaran_tahun_berikutnya', $mode) === 'selalu' ? 'checked' : '' }}>
                            <label class="custom-control-label" for="mode-selalu">
                                Selalu dibuka
                                <small class="text-muted d-block">Tahun berikutnya bisa didaftarkan kapan saja.</small>
                            </label>
                        </div>
                        <div class="custom-control custom-radio mb-2">
                            <input class="custom-control-input" type="radio" id="mode-desember"
                                name="pendaftaran_tahun_berikutnya" value="desember"
                                {{ old('pendaftaran_tahun_berikutnya', $mode) === 'desember' ? 'checked' : '' }}>
                            <label class="custom-control-label" for="mode-desember">
                                Hanya dibuka bulan Desember
                                <small class="text-muted d-block">Di luar Desember, hanya tahun berjalan yang bisa didaftarkan.</small>
                            </label>
                        </div>
                        <div class="custom-control custom-radio mb-2">
                            <input class="custom-control-input" type="radio" id="mode-tutup"
                                name="pendaftaran_tahun_berikutnya" value="tutup"
                                {{ old('pendaftaran_tahun_berikutnya', $mode) === 'tutup' ? 'checked' : '' }}>
                            <label class="custom-control-label" for="mode-tutup">
                                Ditutup
                                <small class="text-muted d-block">Tahun berikutnya tidak bisa didaftarkan sampai dibuka lagi di sini.</small>
                            </label>
                        </div>
                        @error('pendaftaran_tahun_berikutnya')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                    <button type="submit" class="btn btn-success" {{ $tabelSiap ? '' : 'disabled' }}>Simpan Pengaturan</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
