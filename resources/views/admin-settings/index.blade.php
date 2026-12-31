@extends('layouts.template')

@section('content')
<style>
    .admin-grid { display:grid; grid-template-columns:1fr; gap:1.5rem; align-items:stretch; }
    .admin-grid > .card { margin-bottom:0 !important; height:100%; }
    .admin-grid .dataTables_wrapper { width:100%; }
    @media (min-width: 992px) {
        .admin-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); }
        .admin-span-2 { grid-column:1 / -1; }
    }
</style>
<div class="page-header row no-gutters py-4">
    <div class="col-12 text-center text-sm-left mb-0">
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

<div class="admin-grid">
        <div class="card card-small">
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

        <div class="card card-small">
            <div class="card-header border-bottom">
                <h6 class="m-0">Manajemen Hari Libur</h6>
            </div>
            <div class="card-body">
                <p>
                    <small class="text-muted">
                        Notifikasi WA terjadwal (pengingat belum isi kegiatan, reminder
                        kegiatan, laporan bulanan pimpinan) <strong>tidak dikirim</strong>
                        pada Sabtu-Minggu dan tanggal di daftar ini. Daftar di sini adalah
                        sumber kebenaran; API hanya membantu mengisi dan tidak pernah
                        menimpa yang sudah ada. Cuti bersama dan perubahan SKB tetap
                        ditambah manual di sini. Ucapan ulang tahun dan WA penugasan
                        tetap berjalan seperti biasa.
                    </small>
                </p>

                @unless ($tabelLiburSiap)
                    <div class="alert alert-warning" role="alert">
                        Tabel hari libur belum ada di server. Jalankan migrasi dulu.
                        Selama belum termigrasi, hanya Sabtu-Minggu yang dianggap libur.
                    </div>
                @endunless

                <form method="POST" action="{{ route('admin-settings.holidays.import.preview') }}" class="form-inline mb-3">
                    @csrf
                    <label class="mr-2" for="tahun-impor">Ambil hari libur nasional dari API, tahun</label>
                    <input type="number" class="form-control mr-2" id="tahun-impor" name="tahun_impor"
                        value="{{ old('tahun_impor', $tahunBerjalan + 1) }}" min="2020" max="2100" style="width:110px">
                    <button type="submit" class="btn btn-primary" {{ $tabelLiburSiap ? '' : 'disabled' }}>
                        Ambil dari API
                    </button>
                </form>

                @if (!empty($pratinjauImpor))
                    <div class="alert alert-info" role="alert">
                        Pratinjau impor tahun {{ $pratinjauImpor['tahun'] }}:
                        {{ collect($pratinjauImpor['daftar'])->where('sudah_ada', false)->count() }} akan ditambahkan,
                        {{ collect($pratinjauImpor['daftar'])->where('sudah_ada', true)->count() }} sudah ada dan tidak ditimpa.
                        <ul class="mb-2 mt-2">
                            @foreach ($pratinjauImpor['daftar'] as $item)
                                <li>
                                    {{ \Carbon\Carbon::parse($item['tanggal'])->isoFormat('dddd, D MMMM YYYY') }}
                                    - {{ $item['nama'] }}
                                    @if ($item['sudah_ada']) <span class="badge badge-secondary">sudah ada</span> @endif
                                </li>
                            @endforeach
                        </ul>
                        <form method="POST" action="{{ route('admin-settings.holidays.import.confirm') }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-success btn-sm">Ya, Simpan yang Baru</button>
                        </form>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin-settings.holidays.store') }}">
                    @csrf
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label for="libur-tanggal">Tanggal</label>
                            <input type="date" class="form-control" id="libur-tanggal" name="tanggal" value="{{ old('tanggal') }}">
                        </div>
                        <div class="form-group col-md-8">
                            <label for="libur-nama">Nama hari libur</label>
                            <input type="text" class="form-control" id="libur-nama" name="nama"
                                value="{{ old('nama') }}" placeholder="misal: Cuti Bersama Idul Fitri">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="libur-daftar">Atau tambah banyak sekaligus, satu baris satu tanggal</label>
                        <textarea class="form-control" id="libur-daftar" name="daftar" rows="4"
                            placeholder="2027-01-01 Tahun Baru Masehi&#10;2027-03-19 Cuti Bersama">{{ old('daftar') }}</textarea>
                        <small class="text-muted">Format: tahun-bulan-tanggal, spasi, nama hari libur. Tanggal yang sudah ada dilewati.</small>
                    </div>
                    <button type="submit" class="btn btn-success" {{ $tabelLiburSiap ? '' : 'disabled' }}>Tambah Hari Libur</button>
                </form>
            </div>
        </div>

        <div class="card card-small admin-span-2">
            <div class="card-header border-bottom">
                <h6 class="m-0">Daftar Hari Libur</h6>
            </div>
            <div class="card-body">
                @if ($hariLibur->isEmpty())
                    <p class="text-muted mb-0">Belum ada hari libur terdaftar. Sabtu-Minggu tetap dianggap libur.</p>
                @else
                    <div class="table-responsive">
                        <table id="tabel-hari-libur" class="table table-sm mb-0" style="width:100%">
                            <thead>
                                <tr><th>Tanggal</th><th>Nama</th><th>Sumber</th><th>Aksi</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($hariLibur as $libur)
                                    <tr>
                                        <td data-order="{{ \Carbon\Carbon::parse($libur->tanggal)->format('Y-m-d') }}">{{ \Carbon\Carbon::parse($libur->tanggal)->isoFormat('dddd, D MMMM YYYY') }}</td>
                                        <td>{{ $libur->nama }}</td>
                                        <td>
                                            @if ($libur->sumber === 'api')
                                                <span class="badge" style="background:#e0f2fe;color:#075985">API</span>
                                            @else
                                                <span class="badge" style="background:#fef3c7;color:#92400e">Manual</span>
                                            @endif
                                        </td>
                                        <td class="text-right">
                                            <form method="POST" action="{{ route('admin-settings.holidays.destroy', $libur->id) }}"
                                                onsubmit="return confirm('Hapus hari libur {{ addslashes($libur->nama) }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div class="card card-small admin-span-2">
            <div class="card-header border-bottom">
                <h6 class="m-0">Kata Motivasi Pengingat WA</h6>
            </div>
            <div class="card-body">
                <p>
                    <small class="text-muted">
                        Kata motivasi di pengingat WA belum isi kegiatan diambil dari daftar ini,
                        satu untuk semua pegawai per hari, bergilir yang paling lama belum tampil.
                        Hanya yang <strong>aktif</strong> yang bisa tampil. Kutipan dari API masuk
                        sebagai <strong>menunggu</strong> dulu; aktifkan yang disetujui.
                        API hanya dipanggil saat tombol di bawah ditekan, bukan saat pengingat jalan.
                    </small>
                </p>

                @unless ($tabelMotivasiSiap)
                    <div class="alert alert-warning" role="alert">
                        Tabel motivasi belum ada di server. Jalankan migrasi dulu.
                        Selama belum termigrasi, pengingat memakai kata motivasi bawaan.
                    </div>
                @endunless

                <form method="POST" action="{{ route('admin-settings.motivasi.api.preview') }}" class="mb-3">
                    @csrf
                    <button type="submit" class="btn btn-primary" {{ $tabelMotivasiSiap ? '' : 'disabled' }}>
                        Ambil Kutipan dari API
                    </button>
                    <small class="text-muted ml-2">Pratinjau dulu, belum langsung tampil.</small>
                </form>

                @if (!empty($pratinjauMotivasi))
                    <div class="alert alert-info" role="alert">
                        Pratinjau kutipan dari API:
                        {{ collect($pratinjauMotivasi)->where('sudah_ada', false)->count() }} akan masuk sebagai menunggu,
                        {{ collect($pratinjauMotivasi)->where('sudah_ada', true)->count() }} sudah ada dan dilewati.
                        <ul class="mb-2 mt-2">
                            @foreach ($pratinjauMotivasi as $item)
                                <li>
                                    "{{ $item['isi'] }}"@if (!empty($item['penulis'])) - {{ $item['penulis'] }}@endif
                                    @if ($item['sudah_ada']) <span class="badge badge-secondary">sudah ada</span> @endif
                                </li>
                            @endforeach
                        </ul>
                        <form method="POST" action="{{ route('admin-settings.motivasi.api.confirm') }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-success btn-sm">Ya, Masukkan sebagai Menunggu</button>
                        </form>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin-settings.motivasi.store') }}">
                    @csrf
                    <div class="form-group">
                        <label for="motivasi-isi">Tambah manual</label>
                        <textarea class="form-control" id="motivasi-isi" name="isi" rows="2" required
                            placeholder="Isi kata motivasi atau hadist">{{ old('isi') }}</textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label for="motivasi-penulis">Penulis / sumber</label>
                            <input type="text" class="form-control" id="motivasi-penulis" name="penulis"
                                value="{{ old('penulis') }}" placeholder="misal: HR. Bukhari no. 2072">
                        </div>
                        <div class="form-group col-md-3">
                            <label for="motivasi-jenis">Jenis</label>
                            <select class="form-control" id="motivasi-jenis" name="jenis">
                                <option value="kutipan" {{ old('jenis') === 'kutipan' ? 'selected' : '' }}>Kutipan</option>
                                <option value="hadist" {{ old('jenis') === 'hadist' ? 'selected' : '' }}>Hadist</option>
                            </select>
                        </div>
                        <div class="form-group col-md-3">
                            <label for="motivasi-tema">Tema</label>
                            <input type="text" class="form-control" id="motivasi-tema" name="tema"
                                value="{{ old('tema') }}" placeholder="kerja, tim, disiplin">
                        </div>
                        <div class="form-group col-md-2">
                            <label class="d-block">Status</label>
                            <div class="custom-control custom-checkbox mt-2">
                                <input type="checkbox" class="custom-control-input" id="motivasi-aktif"
                                    name="aktif" value="1" checked>
                                <label class="custom-control-label" for="motivasi-aktif">Aktif</label>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-success" {{ $tabelMotivasiSiap ? '' : 'disabled' }}>Tambah Kata Motivasi</button>
                </form>

                <hr>
                @if ($motivasi->isEmpty())
                    <p class="text-muted mb-0">Belum ada kata motivasi di database. Pengingat memakai bawaan.</p>
                @else
                    <p class="text-muted">
                        {{ $motivasi->where('aktif', true)->count() }} aktif,
                        {{ $motivasi->where('aktif', false)->count() }} menunggu persetujuan.
                    </p>
                    <div class="table-responsive">
                        <table id="tabel-motivasi" class="table table-sm mb-0" style="width:100%">
                            <thead>
                                <tr><th>Isi</th><th>Jenis</th><th>Sumber</th><th>Status</th><th>Terakhir Tampil</th><th>Aksi</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($motivasi as $item)
                                    <tr>
                                        <td>
                                            {{ $item->isi }}
                                            @if ($item->penulis)<br><small class="text-muted">- {{ $item->penulis }}</small>@endif
                                            @if ($item->tema)<br><small class="text-muted">Tema: {{ $item->tema }}</small>@endif
                                        </td>
                                        <td>{{ $item->jenis === 'hadist' ? 'Hadist' : 'Kutipan' }}</td>
                                        <td>
                                            @if ($item->sumber === 'api')
                                                <span class="badge" style="background:#e0f2fe;color:#075985">API</span>
                                            @elseif ($item->sumber === 'bawaan')
                                                <span class="badge" style="background:#dcfce7;color:#166534">Bawaan</span>
                                            @else
                                                <span class="badge" style="background:#fef3c7;color:#92400e">Manual</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($item->aktif)
                                                <span class="badge badge-success">Aktif</span>
                                            @else
                                                <span class="badge badge-warning">Menunggu</span>
                                            @endif
                                        </td>
                                        <td data-order="{{ $item->terakhir_tampil ? \Carbon\Carbon::parse($item->terakhir_tampil)->format('Y-m-d') : '' }}">
                                            {{ $item->terakhir_tampil ? \Carbon\Carbon::parse($item->terakhir_tampil)->isoFormat('D MMMM YYYY') : 'Belum pernah' }}
                                            @if ($item->jumlah_tampil)<br><small class="text-muted">{{ $item->jumlah_tampil }} kali</small>@endif
                                        </td>
                                        <td class="text-right" style="white-space:nowrap">
                                            <form method="POST" action="{{ route('admin-settings.motivasi.toggle', $item->id) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm {{ $item->aktif ? 'btn-outline-secondary' : 'btn-success' }}">
                                                    {{ $item->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                            <details class="d-inline-block text-left">
                                                <summary class="btn btn-outline-primary btn-sm">Ubah</summary>
                                                <form method="POST" action="{{ route('admin-settings.motivasi.update', $item->id) }}" class="mt-2" style="min-width:280px">
                                                    @csrf
                                                    @method('PUT')
                                                    <textarea class="form-control mb-2" name="isi" rows="3" required>{{ $item->isi }}</textarea>
                                                    <input type="text" class="form-control mb-2" name="penulis" value="{{ $item->penulis }}" placeholder="Penulis / sumber">
                                                    <div class="form-row">
                                                        <div class="form-group col-6">
                                                            <select class="form-control" name="jenis">
                                                                <option value="kutipan" {{ $item->jenis === 'kutipan' ? 'selected' : '' }}>Kutipan</option>
                                                                <option value="hadist" {{ $item->jenis === 'hadist' ? 'selected' : '' }}>Hadist</option>
                                                            </select>
                                                        </div>
                                                        <div class="form-group col-6">
                                                            <input type="text" class="form-control" name="tema" value="{{ $item->tema }}" placeholder="Tema">
                                                        </div>
                                                    </div>
                                                    <div class="custom-control custom-checkbox mb-2">
                                                        <input type="checkbox" class="custom-control-input" id="motivasi-aktif-{{ $item->id }}"
                                                            name="aktif" value="1" {{ $item->aktif ? 'checked' : '' }}>
                                                        <label class="custom-control-label" for="motivasi-aktif-{{ $item->id }}">Aktif</label>
                                                    </div>
                                                    <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                                                </form>
                                            </details>
                                            <form method="POST" action="{{ route('admin-settings.motivasi.destroy', $item->id) }}" class="d-inline"
                                                onsubmit="return confirm('Hapus kata motivasi ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
</div>
@endsection

@push('scripts')
<script type="text/javascript">
$(document).ready(function() {
    if ($('#tabel-hari-libur').length && $.fn.DataTable) {
        $('#tabel-hari-libur').DataTable({
            scrollX: true,
            searching: true,
            ordering: true,
            order: [[0, 'asc']],
            paging: true,
            pageLength: 10,
            lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'Semua']],
            autoWidth: false,
            columnDefs: [
                { targets: 3, orderable: false, searchable: false }
            ],
            language: {
                search: 'Cari:',
                searchPlaceholder: 'Nama hari libur…',
                lengthMenu: 'Tampilkan _MENU_ baris',
                info: 'Menampilkan _START_–_END_ dari _TOTAL_ hari libur',
                infoEmpty: 'Tidak ada hari libur',
                infoFiltered: '(disaring dari _MAX_ hari libur)',
                zeroRecords: 'Tidak ada hari libur yang cocok',
                paginate: {
                    first: 'Awal',
                    last: 'Akhir',
                    next: 'Berikutnya',
                    previous: 'Sebelumnya'
                }
            }
        });
    }
    if ($('#tabel-motivasi').length && $.fn.DataTable) {
        $('#tabel-motivasi').DataTable({
            scrollX: true,
            searching: true,
            ordering: true,
            order: [[3, 'asc']],
            paging: true,
            pageLength: 10,
            lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'Semua']],
            autoWidth: false,
            columnDefs: [
                { targets: 5, orderable: false, searchable: false }
            ],
            language: {
                search: 'Cari:',
                searchPlaceholder: 'Isi, penulis, tema…',
                lengthMenu: 'Tampilkan _MENU_ baris',
                info: 'Menampilkan _START_–_END_ dari _TOTAL_ kata motivasi',
                infoEmpty: 'Tidak ada kata motivasi',
                infoFiltered: '(disaring dari _MAX_ kata motivasi)',
                zeroRecords: 'Tidak ada kata motivasi yang cocok',
                paginate: {
                    first: 'Awal',
                    last: 'Akhir',
                    next: 'Berikutnya',
                    previous: 'Sebelumnya'
                }
            }
        });
    }
});
</script>
@endpush
