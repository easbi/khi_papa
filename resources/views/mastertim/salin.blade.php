@extends('layouts.template')
@section('content')
<div class="page-header row no-gutters py-4">
    <div class="col-12 col-sm-8 text-center text-sm-left mb-0">
        <span class="text-uppercase page-subtitle">Tim Kerja</span>
        <h3 class="page-title">Salin ke Tahun Berikutnya</h3>
    </div>
</div>

<div class="row"><div class="col"><div class="card card-small mb-4">
    <div class="card-header border-bottom"><h6 class="m-0">Pratinjau Salinan</h6></div>
    <div class="card-body">
        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif
        <p>Tim sumber: <strong>{{ $timkerja->nama_tim_kerja }}</strong> ({{ $timkerja->tahun_kerja }})
           &rarr; tahun tujuan: <strong>{{ $tahunTujuan }}</strong>.</p>
        @if ($timTujuanAda)
            <div class="alert alert-warning">Tim dengan nama yang sama sudah ada di {{ $tahunTujuan }}.
            Salinan akan digabung ke tim itu; yang sudah ada dilewati, tidak didobel.</div>
        @endif
        @unless ($terbuka)
            <div class="alert alert-danger">Pendaftaran tim kerja tahun {{ $tahunTujuan }} sedang ditutup.
            Hubungi admin untuk membukanya di menu Pengaturan Admin.</div>
        @endunless

        <form method="POST" action="{{ route('timkerja.salin.store', $timkerja->id) }}">
            @csrf
            <div class="form-group">
                <label>Nama tim di {{ $tahunTujuan }}</label>
                <input type="text" name="nama_tim_kerja" class="form-control" maxlength="255"
                       value="{{ old('nama_tim_kerja', $timkerja->nama_tim_kerja) }}" required>
                <small class="form-text text-muted">Boleh diubah sekarang, atau nanti lewat menu Edit Tim.</small>
            </div>

            <p class="mb-2">Centang yang mau ikut disalin. Yang dilepas tidak ikut.
               Hasil salinan berdiri sendiri dan bisa diubah lagi sesudahnya; data {{ $timkerja->tahun_kerja }} tidak berubah.</p>

            @forelse ($projects as $p)
                <div class="border rounded p-3 mb-3">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input salin-project" id="p{{ $p->id }}"
                               name="project_ids[]" value="{{ $p->id }}" checked>
                        <label class="custom-control-label font-weight-bold" for="p{{ $p->id }}">Proyek: {{ $p->nama_project }}</label>
                    </div>
                    @foreach ($p->kegiatan as $k)
                        <div class="ml-4 mt-2">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input salin-kegiatan" id="k{{ $k->id }}"
                                       name="kegiatan_ids[]" value="{{ $k->id }}" data-project="{{ $p->id }}" checked>
                                <label class="custom-control-label" for="k{{ $k->id }}">Kegiatan utama: {{ $k->nama_kegiatan_utama }}</label>
                            </div>
                            @foreach ($k->anggota as $a)
                                <div class="custom-control custom-checkbox ml-4">
                                    <input type="checkbox" class="custom-control-input salin-anggota" id="a{{ $a->id }}"
                                           name="anggota_ids[]" value="{{ $a->id }}" data-kegiatan="{{ $k->id }}" checked>
                                    <label class="custom-control-label" for="a{{ $a->id }}">Anggota: {{ $a->nama_anggota ?? $a->anggota_nip }}</label>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            @empty
                <p class="text-muted">Tim ini belum punya proyek. Yang disalin hanya timnya saja.</p>
            @endforelse

            <p id="ringkasan-salin" class="font-weight-bold"></p>
            <button type="submit" class="btn btn-primary" @unless($terbuka) disabled @endunless
                    onclick="return confirm('Salin tim ini ke {{ $tahunTujuan }} sesuai centang di atas?')">
                Ya, Salin ke {{ $tahunTujuan }}
            </button>
            <a href="{{ route('timkerja.index', ['tahun' => $timkerja->tahun_kerja]) }}" class="btn btn-outline-secondary">Batal</a>
        </form>
    </div>
</div></div></div>
@endsection

@push('scripts')
<script>
(function () {
    function ringkas() {
        var p = document.querySelectorAll('.salin-project:checked').length;
        var k = document.querySelectorAll('.salin-kegiatan:checked').length;
        var a = document.querySelectorAll('.salin-anggota:checked').length;
        document.getElementById('ringkasan-salin').textContent =
            'Akan menyalin: 1 tim, ' + p + ' proyek, ' + k + ' kegiatan utama, ' + a + ' alokasi anggota.';
    }
    document.querySelectorAll('.salin-project').forEach(function (cb) {
        cb.addEventListener('change', function () {
            document.querySelectorAll('.salin-kegiatan[data-project="' + cb.value + '"]').forEach(function (k) {
                k.checked = cb.checked; k.dispatchEvent(new Event('change'));
            });
        });
    });
    document.querySelectorAll('.salin-kegiatan').forEach(function (cb) {
        cb.addEventListener('change', function () {
            document.querySelectorAll('.salin-anggota[data-kegiatan="' + cb.value + '"]').forEach(function (a) {
                a.checked = cb.checked;
            });
            ringkas();
        });
    });
    document.querySelectorAll('input[type=checkbox]').forEach(function (cb) {
        cb.addEventListener('change', ringkas);
    });
    ringkas();
})();
</script>
@endpush
