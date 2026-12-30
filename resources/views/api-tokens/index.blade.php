@extends('layouts.template')

@section('content')
<div class="page-header row no-gutters py-4">
    <div class="col-12 col-sm-6 text-center text-sm-left mb-0">
        <span class="text-uppercase page-subtitle">API General KHI</span>
        <h3 class="page-title">Token API</h3>
    </div>
</div>

@if (session('status'))
    <div class="alert alert-success" role="alert">{{ session('status') }}</div>
@endif

@if (session('plain_text_token'))
    <div class="card card-small mb-4 border-success">
        <div class="card-header border-bottom">
            <h6 class="m-0">Token baru Anda</h6>
        </div>
        <div class="card-body">
            <p>Salin token ini sekarang dan simpan di tempat aman. Demi keamanan, token tidak akan ditampilkan lagi.</p>
            <div class="input-group">
                <input id="plain-text-token" class="form-control" type="text" readonly value="{{ session('plain_text_token') }}">
                <div class="input-group-append">
                    <button class="btn btn-success" type="button" onclick="salinToken()">Salin Token</button>
                </div>
            </div>
            <small id="salin-status" class="form-text text-success"></small>
        </div>
    </div>
@endif

<div class="row">
    <div class="col-lg-5 col-md-12">
        <div class="card card-small mb-4">
            <div class="card-header border-bottom">
                <h6 class="m-0">Buat Token Baru</h6>
            </div>
            <div class="card-body">
                <p>Token dipakai aplikasi lain untuk membaca master, membaca kegiatan Anda, dan menambahkan kegiatan atas nama Anda. Pilih masa berlakunya, paling singkat 90 hari.</p>
                <form method="POST" action="{{ route('api-tokens.store') }}">
                    @csrf
                    <div class="form-group">
                        <label for="name">Nama aplikasi</label>
                        <input id="name" class="form-control @error('name') is-invalid @enderror" type="text" name="name" value="{{ old('name') }}" placeholder="misal: Gemini" maxlength="100" required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="form-group">
                        <label for="expires_days">Masa berlaku</label>
                        <select id="expires_days" class="form-control @error('expires_days') is-invalid @enderror" name="expires_days" required>
                            <option value="90" @if(old('expires_days', 90) == 90) selected @endif>90 hari</option>
                            <option value="180" @if(old('expires_days') == 180) selected @endif>6 bulan</option>
                            <option value="365" @if(old('expires_days') == 365) selected @endif>1 tahun</option>
                        </select>
                        @error('expires_days')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <button class="btn btn-primary" type="submit">Buat Token</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7 col-md-12">
        <div class="card card-small mb-4">
            <div class="card-header border-bottom">
                <h6 class="m-0">Token Saya</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Dibuat</th>
                                <th>Terakhir Dipakai</th>
                                <th>Kedaluwarsa</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($tokens as $token)
                                <tr>
                                    <td>{{ $token->name }}</td>
                                    <td>{{ optional($token->created_at)->format('d-m-Y H:i') }}</td>
                                    <td>{{ $token->last_used_at ? $token->last_used_at->format('d-m-Y H:i') : 'Belum pernah' }}</td>
                                    <td>{{ isset($token->expires_at) && $token->expires_at ? $token->expires_at->format('d-m-Y') : '-' }}</td>
                                    <td class="text-right">
                                        <form method="POST" action="{{ route('api-tokens.destroy', $token->id) }}" onsubmit="return confirm('Cabut token ini? Aplikasi yang memakainya tidak bisa mengakses API lagi.')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Cabut</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">Belum ada token API.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-5 col-md-12">
        <div class="card card-small mb-4">
            <div class="card-header border-bottom">
                <h6 class="m-0">Buat Token Aplikasi/Layanan</h6>
            </div>
            <div class="card-body">
                <p>Token untuk aplikasi lain (misal Sepakat) supaya bisa memverifikasi login pegawai dan membaca master pegawai KHI. Token ini tidak terikat akun pribadi dan tidak bisa membaca kegiatan siapa pun.</p>
                @if (!($serviceReady ?? false))
                    <div class="alert alert-warning">Jalankan migrasi dulu di server, lalu muat ulang halaman ini.</div>
                @endif
                <form method="POST" action="{{ route('api-tokens.service.store') }}">
                    @csrf
                    <div class="form-group">
                        <label for="service_name">Nama aplikasi</label>
                        <input id="service_name" class="form-control @error('service_name') is-invalid @enderror" type="text" name="service_name" value="{{ old('service_name') }}" placeholder="misal: Sepakat" maxlength="100" required>
                        @error('service_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="form-group">
                        <label for="service_expires_days">Masa berlaku</label>
                        <select id="service_expires_days" class="form-control" name="service_expires_days" required>
                            <option value="90" selected>90 hari</option>
                            <option value="180">6 bulan</option>
                            <option value="365">1 tahun</option>
                        </select>
                    </div>
                    <button class="btn btn-primary" type="submit" @if (!($serviceReady ?? false)) disabled @endif>Buat Token Layanan</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7 col-md-12">
        <div class="card card-small mb-4">
            <div class="card-header border-bottom">
                <h6 class="m-0">Token Aplikasi/Layanan</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Aplikasi</th>
                                <th>Dibuat</th>
                                <th>Terakhir Dipakai</th>
                                <th>Kedaluwarsa</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($serviceTokens ?? [] as $token)
                                <tr>
                                    <td>{{ optional($token->tokenable)->name ?? $token->name }}</td>
                                    <td>{{ optional($token->created_at)->format('d-m-Y H:i') }}</td>
                                    <td>{{ $token->last_used_at ? $token->last_used_at->format('d-m-Y H:i') : 'Belum pernah' }}</td>
                                    <td>{{ isset($token->expires_at) && $token->expires_at ? $token->expires_at->format('d-m-Y') : '-' }}</td>
                                    <td class="text-right">
                                        <form method="POST" action="{{ route('api-tokens.service.destroy', $token->id) }}" onsubmit="return confirm('Cabut token layanan ini? Aplikasi itu tidak bisa verifikasi login lagi.')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Cabut</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">Belum ada token layanan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card card-small mb-4">
            <div class="card-header border-bottom">
                <h6 class="m-0">Dokumentasi Penggunaan Token</h6>
            </div>
            <div class="card-body">
                <style>
                    .khi-doc pre {
                        background: #f6f8fa;
                        border: 1px solid #e9ecef;
                        border-radius: 6px;
                        padding: 12px;
                        font-size: 13px;
                        overflow-x: auto;
                        white-space: pre;
                    }

                    .khi-doc h6 {
                        margin-top: 1.25rem;
                    }

                    .khi-doc table {
                        font-size: 14px;
                    }
                </style>
                <div class="khi-doc">
                    <p>Ada dua jenis token. <strong>Token pribadi</strong> (Buat Token Baru) bertindak atas nama Anda: membaca master, membaca kegiatan Anda, dan menambah kegiatan atas nama Anda. <strong>Token aplikasi/layanan</strong> milik aplikasi lain, tidak terikat akun pribadi, dan hanya bisa memverifikasi login pegawai serta membaca master pegawai. Satu aplikasi memakai satu token sendiri, jangan berbagi token antar aplikasi.</p>

                    <h6>Alamat dasar dan header</h6>
                    <pre>{{ url('/api/v1') }}</pre>
                    <p>Setiap permintaan wajib membawa token dan menerima JSON:</p>
                    <pre>Authorization: Bearer TOKEN_ANDA
Accept: application/json
Content-Type: application/json</pre>
                    <p>Simpan token di berkas <code>.env</code> aplikasi pemakai, jangan di kode, repo, chat, atau tangkapan layar. Token hanya ditampilkan sekali saat dibuat; kalau hilang, buat token baru lalu cabut yang lama dengan tombol <strong>Cabut</strong> di tabel di atas.</p>

                    <h6>Cek token masih hidup</h6>
                    <pre>curl {{ url('/api/v1/me') }} \
  -H "Authorization: Bearer TOKEN_ANDA" \
  -H "Accept: application/json"</pre>
                    <p>Token pribadi membalas profil pemiliknya beserta izin dan tanggal kedaluwarsa token. Token layanan membalas nama aplikasi, izinnya, dan tanggal kedaluwarsanya, cocok untuk peringatan sebelum token habis.</p>

                    <h6>Token pribadi: endpoint</h6>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Method</th>
                                    <th>Endpoint</th>
                                    <th>Kegunaan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>GET</td>
                                    <td><code>/master/assignments?tahun=2026</code></td>
                                    <td>Kombinasi Tim Kerja, Project, dan Kegiatan Utama milik pemilik token. <code>tahun=all</code> untuk semua tahun.</td>
                                </tr>
                                <tr>
                                    <td>GET</td>
                                    <td><code>/master/tim-kerja</code>, <code>/master/projects?tim_kerja_id=</code>, <code>/master/kegiatan-utama?project_id=&amp;tim_kerja_id=</code></td>
                                    <td>Daftar master untuk pilihan berjenjang.</td>
                                </tr>
                                <tr>
                                    <td>GET</td>
                                    <td><code>/activities?date=2026-12-30</code></td>
                                    <td>Kegiatan pemilik token. Bisa juga <code>from</code> + <code>to</code>, <code>jenis_kegiatan</code>, dan <code>per_page</code> 1-100.</td>
                                </tr>
                                <tr>
                                    <td>POST</td>
                                    <td><code>/activities</code></td>
                                    <td>Menambah kegiatan atas nama pemilik token, validasinya sama dengan form web.</td>
                                </tr>
                                <tr>
                                    <td>POST</td>
                                    <td><code>/logout</code></td>
                                    <td>Mencabut token yang sedang dipakai.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p>Contoh menambah kegiatan. Untuk UTAMA, <code>tim_kerja_id</code>, <code>project_id</code>, dan <code>kegiatan_utama_id</code> wajib dan harus saling cocok, ambil dari <code>/master/assignments</code>. Untuk TAMBAHAN ketiganya dikosongkan. Isi <code>external_id</code> yang unik per kegiatan supaya kiriman ulang tidak dobel: kiriman kedua dengan <code>external_id</code> sama membalas baris yang sudah ada dengan <code>duplicate: true</code>.</p>
                    <pre>curl -X POST {{ url('/api/v1/activities') }} \
  -H "Authorization: Bearer TOKEN_ANDA" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
    "wfo_wfh": "WFO",
    "jenis_kegiatan": "UTAMA",
    "tim_kerja_id": 37,
    "project_id": 170,
    "kegiatan_utama_id": 364,
    "kegiatan": "Nama kegiatan",
    "keterangan": "Keterangan tambahan",
    "tgl": "2026-12-30",
    "kuantitas": 1,
    "satuan": "kegiatan",
    "link": "https://contoh.go.id/bukti",
    "is_done": true,
    "source": "nama-aplikasi",
    "external_id": "id-unik-kegiatan-ini"
  }'</pre>
                    <p><code>wfo_wfh</code> yang diterima: WFO, WFH, WFA, Lembur, Adhoc, TL, Lainnya. Berhasil membalas <code>201</code> dengan data kegiatan; data tidak valid membalas <code>422</code> berisi daftar kesalahan per field.</p>

                    <h6>Token aplikasi/layanan: endpoint</h6>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Method</th>
                                    <th>Endpoint</th>
                                    <th>Kegunaan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>POST</td>
                                    <td><code>/auth/verify</code></td>
                                    <td>Memverifikasi username/email + kata sandi pegawai KHI untuk login di aplikasi lain.</td>
                                </tr>
                                <tr>
                                    <td>GET</td>
                                    <td><code>/master/employees</code></td>
                                    <td>Daftar pegawai untuk sinkronisasi: id, nama, username, email, nip, organisasi, unit kerja, nomor HP.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <pre>curl -X POST {{ url('/api/v1/auth/verify') }} \
  -H "Authorization: Bearer TOKEN_LAYANAN" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"username": "username-atau-email-pegawai", "password": "kata-sandi-pegawai"}'</pre>
                    <p>Benar membalas <code>200</code> dengan profil pegawai: <code>id</code>, <code>fullname</code>, <code>username</code>, <code>email</code>, <code>nip</code>, <code>organisasi</code>, <code>unit_kerja</code>, <code>no_hp</code>. Salah membalas <code>401</code> dengan pesan yang sama baik username tidak dikenal maupun kata sandi salah. Percobaan dibatasi 10 kali per menit dan 10 kegagalan per aplikasi + identitas dalam 5 menit, selebihnya <code>429</code>. Endpoint ini tidak menerbitkan token untuk pegawai; sesi login diatur aplikasi pemakai sendiri.</p>

                    <h6>Kode balasan</h6>
                    <ul>
                        <li><code>401</code> token tidak ada, salah, kedaluwarsa, atau sudah dicabut. Buat token baru di halaman ini.</li>
                        <li><code>403</code> token benar tetapi jenis atau izinnya tidak cocok, misalnya token pribadi dipakai ke endpoint layanan atau sebaliknya.</li>
                        <li><code>422</code> data kiriman tidak valid, periksa daftar kesalahan di balasannya.</li>
                        <li><code>429</code> terlalu banyak percobaan, tunggu sebentar lalu coba lagi.</li>
                    </ul>

                    <h6>Perpanjangan token</h6>
                    <p>Masa berlaku token 90 hari, 6 bulan, atau 1 tahun. Sebelum kedaluwarsa: buat token baru di halaman ini, ganti token di <code>.env</code> aplikasi pemakai, tes dengan <code>GET /me</code>, lalu cabut token lama. Dengan urutan itu aplikasi tidak pernah putus akses.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function salinToken() {
        var input = document.getElementById('plain-text-token');
        var status = document.getElementById('salin-status');
        input.select();
        input.setSelectionRange(0, input.value.length);
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(input.value).then(function () {
                status.textContent = 'Token sudah disalin.';
            }, function () {
                document.execCommand('copy');
                status.textContent = 'Token sudah disalin.';
            });
        } else {
            document.execCommand('copy');
            status.textContent = 'Token sudah disalin.';
        }
    }
</script>
@endsection
