<x-guest-layout>
    <style>
        /* Login KHI v3 — mengikuti mockup Easbi (mockup-login-KHI.html) */
        .khi-login{display:flex;min-height:100vh;background:#f4f7fb;color:#102341;font-family:Nunito,"Segoe UI",ui-sans-system,system-ui,-apple-system,sans-serif}
        .khi-login__hero{flex:0 0 45%;padding:34px;color:#fff;display:flex;flex-direction:column;background:linear-gradient(150deg,#063563,#08597f 55%,#0f736f)}
        /* Identitas satu baris: BPS | KHI dalam satu wadah putih */
        .khi-login__brand{display:flex;align-items:center;gap:14px;background:#fff;color:#102341;border-radius:14px;padding:12px 16px;align-self:flex-start;flex-wrap:wrap;max-width:100%}
        .khi-login__logo{width:44px;height:44px;flex:none;display:grid;place-items:center}
        .khi-login__logo img{display:block;width:100%;height:100%;object-fit:contain}
        .khi-login__bps-text{font-family:'Arial Narrow','Liberation Sans Narrow',Arial,sans-serif;font-weight:700;font-style:italic;font-size:17px;line-height:1.15;text-transform:uppercase;white-space:nowrap}
        .khi-login__sep{width:1px;height:40px;background:#dbe2ec;flex:none}
        .khi-login__app-name{font-size:22px;font-weight:800;display:block;letter-spacing:1px;line-height:1.1}
        .khi-login__app-full{color:#5b6b7f;font-weight:700;font-size:13px;white-space:nowrap}
        .khi-login__msg{margin:auto 0}
        .khi-login__msg h1{margin:0;font-size:clamp(32px,3.4vw,52px);line-height:1.12;letter-spacing:-1px;font-weight:800}
        .khi-login__msg h1 span{color:#5eead4;display:block}
        .khi-login__lead{margin-top:18px;font-size:17px;line-height:1.65;color:#dbeafe;max-width:470px}
        .khi-login__benefits{list-style:none;margin:40px 0 0;padding:0;display:grid;gap:16px}
        .khi-login__benefits li{display:flex;gap:12px;font-size:14px;line-height:1.5;color:#dbeafe}
        .khi-login__benefits i{color:#5eead4;font-style:normal;font-weight:800}
        .khi-login__benefits b{color:#fff}
        .khi-login__panel{flex:1;display:grid;place-items:center;padding:32px 24px}
        .khi-login__box{width:100%;max-width:420px}
        .khi-login__box h2{margin:0;font-size:34px;letter-spacing:-.5px;font-weight:800}
        .khi-login__sub{color:#4a5a70;margin:8px 0 28px;line-height:1.6}
        .khi-login__alert{border-radius:10px;padding:11px 14px;margin-bottom:18px;font-size:14px;line-height:1.55}
        .khi-login__alert--error{background:#fef2f2;border:1px solid #fca5a5;color:#991b1b}
        .khi-login__alert--status{background:#f0fdfa;border:1px solid #99f6e4;color:#115e59}
        .khi-login__alert ul{margin:0;padding-left:18px}
        .khi-login__field label{display:block;font-size:14px;font-weight:700;margin-bottom:8px}
        .khi-login__input-wrap{display:flex;align-items:center;height:52px;border:1px solid #8494a7;border-radius:12px;background:#fff;padding:0 6px 0 16px;margin-bottom:18px}
        .khi-login__input-wrap:focus-within{border-color:#0369a1;box-shadow:0 0 0 3px #bae6fd}
        .khi-login__input{flex:1;min-width:0;height:100%;border:0;outline:0;background:none;font:inherit;font-size:16px;color:#102341}
        .khi-login__eye{width:44px;height:40px;flex:none;border:0;background:none;color:#0369a1;display:grid;place-items:center;cursor:pointer;border-radius:8px}
        .khi-login__caps{display:none;color:#92400e;font-size:13px;font-weight:700;margin:-10px 0 16px}
        .khi-login__caps.is-on{display:block}
        .khi-login__row{display:flex;justify-content:space-between;align-items:center;gap:16px;font-size:14px;margin:2px 0 22px}
        .khi-login__remember{display:flex;gap:8px;align-items:center;font-weight:400;cursor:pointer}
        .khi-login__remember input{width:18px;height:18px;accent-color:#0369a1}
        .khi-login__forgot{color:#0369a1;font-weight:700;text-decoration:none}
        .khi-login__forgot:hover{text-decoration:underline}
        .khi-login__submit{width:100%;height:54px;border:0;border-radius:12px;color:#fff;font:inherit;font-weight:800;font-size:16px;background:linear-gradient(90deg,#0369a1,#0f766e);cursor:pointer}
        .khi-login__submit:hover:not(:disabled){filter:brightness(1.06)}
        .khi-login__submit:disabled{opacity:.65;cursor:wait}
        /* Fokus keyboard terlihat jelas */
        .khi-login button:focus-visible,.khi-login a:focus-visible,.khi-login__remember input:focus-visible{outline:3px solid #0ea5e9;outline-offset:2px}
        .khi-login__note{margin-top:18px;text-align:center;font-size:13.5px;line-height:1.6;color:#5b6b7f}
        /* Layar laptop pendek: tidak ada yang terpotong */
        @media(max-height:820px) and (min-width:861px){
            .khi-login__hero{padding:24px 34px}
            .khi-login__msg h1{font-size:clamp(30px,3vw,44px)}
            .khi-login__lead{margin-top:12px;font-size:15px}
            .khi-login__benefits{margin-top:24px;gap:10px}
            .khi-login__panel{padding:20px 24px}
            .khi-login__sub{margin-bottom:20px}
        }
        /* Ponsel: header logo ringkas, form tampil pertama sesudahnya */
        @media(max-width:860px){
            .khi-login{flex-direction:column}
            .khi-login__hero{flex:none;padding:18px}
            .khi-login__msg{display:none}
            .khi-login__brand{align-self:center;flex-wrap:nowrap;gap:8px;padding:10px}
            .khi-login__bps-text{font-size:13px}
            .khi-login__logo{width:32px;height:32px}
            .khi-login__sep{height:32px}
            .khi-login__app-name{font-size:17px}
            .khi-login__app-full{display:none}
            .khi-login__box h2{font-size:28px}
        }
    </style>

    <main class="khi-login">
        <section class="khi-login__hero" aria-label="Tentang KHI">
            <div class="khi-login__brand">
                <div class="khi-login__logo"><img src="{{ asset('template/images/avatars/bps.png') }}" alt="Logo BPS"></div>
                <div class="khi-login__bps-text">Badan Pusat Statistik<br>Kota Padang Panjang</div>
                <div class="khi-login__sep" aria-hidden="true"></div>
                <div class="khi-login__logo"><img src="{{ asset('favicon.ico') }}" alt="Logo aplikasi KHI"></div>
                <div>
                    <span class="khi-login__app-name">KHI</span>
                    <small class="khi-login__app-full">Kegiatan Hari Ini</small>
                </div>
            </div>

            <div class="khi-login__msg">
                <h1>Kegiatan tercatat,<span>laporan akurat.</span></h1>
                <p class="khi-login__lead">Catat kegiatan harian, pantau capaian tim, dan siapkan bahan laporan tanpa mengulang pekerjaan yang sama.</p>
                <ul class="khi-login__benefits" aria-label="Manfaat KHI">
                    <li><i aria-hidden="true">✓</i><span><b>Catat cepat.</b> Kegiatan harian tersimpan rapi.</span></li>
                    <li><i aria-hidden="true">✓</i><span><b>Pantau tim.</b> Progres kerja terlihat jelas.</span></li>
                    <li><i aria-hidden="true">✓</i><span><b>Siap laporan.</b> Rekap bulanan sampai tahunan.</span></li>
                </ul>
            </div>
        </section>

        <section class="khi-login__panel">
            <div class="khi-login__box">
                <h2>Selamat datang kembali</h2>
                <p class="khi-login__sub">Masuk untuk melanjutkan catatan kerja hari ini.</p>

                @if ($errors->any())
                    <div class="khi-login__alert khi-login__alert--error" role="alert">
                        <ul>
                            @foreach ($errors->all() as $error)
                                @if (str_contains($error, 'These credentials') || $error === __('auth.failed'))
                                    <li>Username atau password salah. Periksa lagi, lalu coba masuk.</li>
                                @else
                                    <li>{{ $error }}</li>
                                @endif
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if (session('status'))
                    <div class="khi-login__alert khi-login__alert--status" role="status">{{ session('status') }}</div>
                @endif

                <form method="POST" action="{{ route('login') }}" id="khi-login-form">
                    @csrf

                    <div class="khi-login__field">
                        <label for="username">Username</label>
                        <div class="khi-login__input-wrap">
                            <input id="username" class="khi-login__input" type="text" name="username" value="{{ old('username') }}" autocomplete="username" required autofocus>
                        </div>
                    </div>

                    <div class="khi-login__field">
                        <label for="password">Password</label>
                        <div class="khi-login__input-wrap">
                            <input id="password" class="khi-login__input" type="password" name="password" autocomplete="current-password" required aria-describedby="caps-warning">
                            <button class="khi-login__eye" type="button" id="toggle-password" aria-controls="password" aria-pressed="false" aria-label="Tampilkan password" title="Tampilkan password">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                        <p class="khi-login__caps" id="caps-warning" role="status">Caps Lock sedang aktif.</p>
                    </div>

                    <div class="khi-login__row">
                        <label class="khi-login__remember" for="remember_me">
                            <input id="remember_me" type="checkbox" name="remember">
                            <span>Ingat saya</span>
                        </label>

                        @if (Route::has('password.request'))
                            <a class="khi-login__forgot" href="{{ route('password.request') }}">Lupa password?</a>
                        @endif
                    </div>

                    <button class="khi-login__submit" type="submit" id="khi-login-submit">Masuk ke KHI</button>
                </form>

                <p class="khi-login__note">Gunakan akun resmi yang terdaftar di KHI.<br>Jangan bagikan password kepada siapa pun.<br>KHI versi {{ config('app.version') }}</p>
            </div>
        </section>
    </main>

    <script>
        (function () {
            var password = document.getElementById('password');
            var toggle = document.getElementById('toggle-password');
            var caps = document.getElementById('caps-warning');
            var form = document.getElementById('khi-login-form');
            var submit = document.getElementById('khi-login-submit');

            if (password && toggle) {
                toggle.addEventListener('click', function () {
                    var showing = password.type === 'text';
                    password.type = showing ? 'password' : 'text';
                    toggle.setAttribute('aria-pressed', showing ? 'false' : 'true');
                    toggle.setAttribute('aria-label', showing ? 'Tampilkan password' : 'Sembunyikan password');
                    toggle.setAttribute('title', showing ? 'Tampilkan password' : 'Sembunyikan password');
                    password.focus();
                });
            }

            if (password && caps) {
                var checkCaps = function (event) {
                    if (event.getModifierState) {
                        caps.classList.toggle('is-on', event.getModifierState('CapsLock'));
                    }
                };
                password.addEventListener('keydown', checkCaps);
                password.addEventListener('keyup', checkCaps);
                password.addEventListener('blur', function () {
                    caps.classList.remove('is-on');
                });
            }

            if (form && submit) {
                form.addEventListener('submit', function () {
                    if (submit.disabled) return;
                    submit.disabled = true;
                    submit.textContent = 'Memeriksa…';
                });
            }
        })();
    </script>
</x-guest-layout>
