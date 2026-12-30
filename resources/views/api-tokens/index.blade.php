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
