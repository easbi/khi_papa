<x-guest-layout>
    <style>
        .khi-login{min-height:100vh;display:grid;grid-template-columns:minmax(0,1.08fr) minmax(380px,.92fr);background:#f4f7fb;color:#10233f;font-family:Nunito,ui-sans-system,system-ui,-apple-system,"Segoe UI",sans-serif}
        .khi-login__brand{position:relative;overflow:hidden;display:flex;flex-direction:column;justify-content:space-between;gap:28px;padding:clamp(28px,4.5vw,56px);background:radial-gradient(circle at 88% 12%,rgba(45,212,191,.28),transparent 34%),radial-gradient(circle at 8% 92%,rgba(249,115,22,.24),transparent 36%),linear-gradient(145deg,#062b57 0%,#075985 52%,#0f766e 100%);color:#fff}
        .khi-login__brand::before{content:"";position:absolute;inset:0;background-image:linear-gradient(rgba(255,255,255,.055) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.055) 1px,transparent 1px);background-size:44px 44px;mask-image:linear-gradient(180deg,rgba(0,0,0,.85),transparent 88%);pointer-events:none}
        .khi-login__brand>*{position:relative;z-index:1}
        /* Identitas satu baris menyatu: BPS | KHI, satu wadah putih */
        .khi-login__identity{display:flex;align-items:center;gap:18px;align-self:flex-start;max-width:100%;padding:12px 20px 12px 14px;border-radius:18px;background:#fff;box-shadow:0 12px 28px rgba(0,0,0,.16)}
        .khi-login__bps{display:flex;align-items:center;gap:12px;min-width:0}
        .khi-login__bps img{display:block;width:62px;height:46px;object-fit:contain;flex:none}
        .khi-login__bps-text{color:#111827;font-family:'Arial Narrow','Liberation Sans Narrow',Arial,sans-serif;font-weight:700;font-style:italic;font-size:20px;line-height:1.08;letter-spacing:.01em;text-transform:uppercase;white-space:nowrap}
        .khi-login__identity-divider{width:1px;align-self:stretch;min-height:48px;background:#cbd5e1;flex:none}
        .khi-login__app{display:flex;align-items:center;gap:12px;min-width:0}
        .khi-login__mark{display:grid;place-items:center;width:52px;height:52px;flex:none}
        .khi-login__mark img{display:block;width:100%;height:100%;object-fit:contain}
        .khi-login__app-name{color:#0f172a;font-size:30px;font-weight:900;letter-spacing:.06em;line-height:1}
        .khi-login__app-full{margin-top:3px;color:#475569;font-size:13px;font-weight:700;line-height:1.2;white-space:nowrap}
        .khi-login__hero{max-width:620px}
        .khi-login__hero h1{margin:0;font-size:clamp(40px,5.4vw,68px);line-height:1;letter-spacing:-.045em;font-weight:900}
        .khi-login__hero h1 span{color:#5eead4}
        .khi-login__hero p{max-width:520px;margin:20px 0 0;color:rgba(255,255,255,.78);font-size:clamp(15px,1.5vw,18px);line-height:1.6}
        /* Manfaat: daftar ikon + teks tanpa kotak */
        .khi-login__benefits{list-style:none;margin:0;padding:0;display:grid;gap:14px;max-width:520px}
        .khi-login__benefits li{display:flex;align-items:flex-start;gap:12px}
        .khi-login__benefits svg{flex:none;width:22px;height:22px;margin-top:1px;color:#5eead4}
        .khi-login__benefits strong{display:block;font-size:15px;line-height:1.35}
        .khi-login__benefits span{display:block;color:rgba(255,255,255,.68);font-size:13px;line-height:1.45}
        .khi-login__panel{display:flex;align-items:center;justify-content:center;padding:clamp(24px,5vw,64px)}
        .khi-login__card{width:min(100%,430px)}
        .khi-login__card h2{margin:0;font-size:clamp(30px,4vw,40px);line-height:1.08;letter-spacing:-.035em;font-weight:900}
        .khi-login__subtitle{margin:12px 0 28px;color:#64748b;font-size:16px;line-height:1.6}
        .khi-login__alert{margin-bottom:20px;padding:14px 16px;border-radius:14px;font-size:14px;line-height:1.55}
        .khi-login__alert--error{border:1px solid #fecdd3;background:#fff1f2;color:#9f1239}
        .khi-login__alert--status{border:1px solid #99f6e4;background:#f0fdfa;color:#115e59}
        .khi-login__alert ul{margin:0;padding-left:18px}
        .khi-login__field{margin-bottom:18px}
        .khi-login__field label{display:block;margin-bottom:8px;color:#334155;font-size:14px;font-weight:800}
        .khi-login__input-wrap{position:relative}
        .khi-login__input{width:100%;box-sizing:border-box;padding:15px 16px;border:1.5px solid #cbd5e1;border-radius:15px;background:#fff;color:#0f172a;font:inherit;font-size:16px;outline:none;transition:border-color .18s ease,box-shadow .18s ease}
        .khi-login__input::placeholder{color:#94a3b8}
        .khi-login__input:focus{border-color:#0284c7;box-shadow:0 0 0 4px rgba(2,132,199,.14)}
        .khi-login__input--password{padding-right:92px}
        .khi-login__toggle{position:absolute;top:50%;right:8px;transform:translateY(-50%);padding:7px 10px;border:0;border-radius:10px;background:#e0f2fe;color:#0369a1;font:inherit;font-size:13px;font-weight:800;cursor:pointer}
        .khi-login__toggle:hover{background:#bae6fd}
        .khi-login__caps{display:none;margin-top:8px;color:#b45309;font-size:13px;font-weight:700}
        .khi-login__caps.is-on{display:block}
        .khi-login__row{display:flex;align-items:center;justify-content:space-between;gap:16px;margin:4px 0 24px;font-size:14px}
        .khi-login__remember{display:inline-flex;align-items:center;gap:9px;color:#475569;cursor:pointer}
        .khi-login__remember input{width:18px;height:18px;accent-color:#0284c7}
        .khi-login__forgot{color:#0369a1;font-weight:800;text-decoration:none}
        .khi-login__forgot:hover{text-decoration:underline}
        .khi-login__submit{width:100%;padding:16px 20px;border:0;border-radius:15px;background:linear-gradient(135deg,#0369a1,#0f766e);color:#fff;font:inherit;font-size:16px;font-weight:900;cursor:pointer;box-shadow:0 14px 28px rgba(3,105,161,.24);transition:transform .18s ease,box-shadow .18s ease,filter .18s ease,opacity .18s ease}
        .khi-login__submit:hover:not(:disabled){filter:brightness(1.06);transform:translateY(-1px);box-shadow:0 18px 34px rgba(3,105,161,.28)}
        .khi-login__submit:disabled{opacity:.65;cursor:wait;transform:none}
        /* Fokus keyboard terlihat jelas di semua elemen interaktif */
        .khi-login__input:focus-visible,.khi-login__submit:focus-visible,.khi-login__toggle:focus-visible,.khi-login__forgot:focus-visible,.khi-login__remember input:focus-visible{outline:3px solid rgba(249,115,22,.55);outline-offset:3px}
        .khi-login__foot{margin:24px 0 0;color:#94a3b8;font-size:13px;line-height:1.6;text-align:center}
        /* Layar laptop pendek: tidak ada yang terpotong */
        @media(max-height:820px) and (min-width:901px){
            .khi-login__brand{gap:18px;padding:28px clamp(28px,4vw,48px)}
            .khi-login__hero h1{font-size:clamp(34px,4.4vw,52px)}
            .khi-login__hero p{margin-top:14px;font-size:15px}
            .khi-login__benefits{gap:10px}
            .khi-login__panel{padding:24px clamp(24px,4vw,48px)}
            .khi-login__subtitle{margin-bottom:20px}
        }
        /* Ponsel: header logo ringkas, form tampil pertama */
        @media(max-width:900px){
            .khi-login{display:flex;flex-direction:column}
            .khi-login__brand{order:1;gap:0;padding:16px 20px}
            .khi-login__hero,.khi-login__benefits{display:none}
            .khi-login__panel{order:2;align-items:flex-start;padding:30px 24px 44px}
        }
        @media(max-width:560px){
            .khi-login__identity{gap:12px;padding:10px 14px 10px 10px;border-radius:14px}
            .khi-login__bps img{width:48px;height:36px}
            .khi-login__bps-text{font-size:15px}
            .khi-login__mark{width:42px;height:42px}
            .khi-login__app-name{font-size:24px}
            .khi-login__app-full{font-size:11px}
            .khi-login__panel{padding:28px 20px 40px}
            .khi-login__row{align-items:flex-start;flex-direction:column;gap:12px}
        }
        @media(prefers-reduced-motion:reduce){.khi-login__submit,.khi-login__input{transition:none}}
    </style>

    <main class="khi-login">
        <section class="khi-login__brand" aria-label="Tentang KHI">
            <div class="khi-login__identity">
                <div class="khi-login__bps">
                    <img src="{{ asset('template/images/avatars/bps.png') }}" alt="Logo BPS">
                    <div class="khi-login__bps-text">Badan Pusat Statistik<br>Kota Padang Panjang</div>
                </div>
                <div class="khi-login__identity-divider" aria-hidden="true"></div>
                <div class="khi-login__app">
                    <div class="khi-login__mark"><img src="{{ asset('favicon.ico') }}" alt="Logo aplikasi KHI"></div>
                    <div>
                        <div class="khi-login__app-name">KHI</div>
                        <div class="khi-login__app-full">Kegiatan Hari Ini</div>
                    </div>
                </div>
            </div>

            <div class="khi-login__hero">
                <h1>Kegiatan tercatat,<br><span>laporan akurat.</span></h1>
                <p>Catat kegiatan harian, pantau capaian tim, dan siapkan bahan laporan tanpa mengulang pekerjaan yang sama.</p>
            </div>

            <ul class="khi-login__benefits" aria-label="Manfaat KHI">
                <li>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                    <div><strong>Catat cepat</strong><span>Kegiatan harian tersimpan rapi.</span></div>
                </li>
                <li>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    <div><strong>Pantau tim</strong><span>Progres kerja terlihat jelas.</span></div>
                </li>
                <li>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M16 13H8"/><path d="M16 17H8"/></svg>
                    <div><strong>Siap laporan</strong><span>Rekap bulanan sampai tahunan.</span></div>
                </li>
            </ul>
        </section>

        <section class="khi-login__panel">
            <div class="khi-login__card">
                <h2>Selamat datang kembali</h2>
                <p class="khi-login__subtitle">Masuk dengan akun KHI untuk melanjutkan catatan kerja hari ini.</p>

                @if ($errors->any())
                    <div class="khi-login__alert khi-login__alert--error" role="alert">
                        <ul>
                            @foreach ($errors->all() as $error)
                                @if (str_contains($error, 'These credentials') || $error === __('auth.failed'))
                                    <li>Username atau password salah.</li>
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
                        <input id="username" class="khi-login__input" type="text" name="username" value="{{ old('username') }}" placeholder="Masukkan username" autocomplete="username" required autofocus>
                    </div>

                    <div class="khi-login__field">
                        <label for="password">Password</label>
                        <div class="khi-login__input-wrap">
                            <input id="password" class="khi-login__input khi-login__input--password" type="password" name="password" placeholder="Masukkan password" autocomplete="current-password" required aria-describedby="caps-warning">
                            <button class="khi-login__toggle" type="button" id="toggle-password" aria-controls="password" aria-pressed="false">Lihat</button>
                        </div>
                        <p class="khi-login__caps" id="caps-warning" role="status">Caps Lock menyala.</p>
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

                <p class="khi-login__foot">Gunakan akun resmi yang terdaftar di KHI.<br>Jangan bagikan password kepada siapa pun.</p>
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
                    toggle.textContent = showing ? 'Lihat' : 'Sembunyi';
                    toggle.setAttribute('aria-pressed', showing ? 'false' : 'true');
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
