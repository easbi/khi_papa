<x-guest-layout>
    <style>
        .khi-login{min-height:100vh;display:grid;grid-template-columns:minmax(0,1.08fr) minmax(380px,.92fr);background:#f4f7fb;color:#10233f;font-family:Nunito,ui-sans-system,system-ui,-apple-system,"Segoe UI",sans-serif}
        .khi-login__brand{position:relative;overflow:hidden;display:flex;flex-direction:column;justify-content:space-between;padding:clamp(28px,5vw,64px);background:radial-gradient(circle at 88% 12%,rgba(45,212,191,.28),transparent 34%),radial-gradient(circle at 8% 92%,rgba(249,115,22,.24),transparent 36%),linear-gradient(145deg,#062b57 0%,#075985 52%,#0f766e 100%);color:#fff}
        .khi-login__brand::before{content:"";position:absolute;inset:0;background-image:linear-gradient(rgba(255,255,255,.055) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.055) 1px,transparent 1px);background-size:44px 44px;mask-image:linear-gradient(180deg,rgba(0,0,0,.85),transparent 88%);pointer-events:none}
        .khi-login__brand>*{position:relative;z-index:1}
        .khi-login__office{display:flex;flex-direction:column;align-items:flex-start;gap:18px}.khi-login__app{display:flex;align-items:center;gap:16px}
        .khi-login__mark{display:grid;place-items:center;width:58px;height:58px;padding:7px;box-sizing:border-box;border-radius:16px;background:#fff;box-shadow:0 12px 28px rgba(0,0,0,.18)}.khi-login__mark img{display:block;width:100%;height:100%;object-fit:contain}
        .khi-login__app-name{font-size:34px;font-weight:900;letter-spacing:.06em;line-height:1}.khi-login__divider{width:1px;height:54px;background:rgba(255,255,255,.35)}.khi-login__bps{display:flex;align-items:center;gap:12px;padding:9px 16px 9px 12px;border-radius:16px;background:#fff;box-shadow:0 12px 28px rgba(0,0,0,.16)}.khi-login__bps img{display:block;width:64px;height:48px;object-fit:contain}.khi-login__bps-text{color:#111827;font-family:'Arial Narrow','Liberation Sans Narrow',Arial,sans-serif;font-weight:700;font-style:italic;font-size:21px;line-height:1.08;letter-spacing:.01em;text-transform:uppercase;white-space:nowrap}
        .khi-login__hero{max-width:620px;padding:56px 0 42px}
        .khi-login__eyebrow{display:inline-flex;align-items:center;gap:8px;margin-bottom:20px;padding:7px 12px;border:1px solid rgba(255,255,255,.24);border-radius:999px;background:rgba(255,255,255,.10);color:#ccfbf1;font-size:12px;font-weight:800;letter-spacing:.12em;text-transform:uppercase}
        .khi-login__eyebrow::before{content:"";width:8px;height:8px;border-radius:50%;background:#fb923c;box-shadow:0 0 0 5px rgba(251,146,60,.18)}
        .khi-login__hero h1{margin:0;font-size:clamp(42px,6vw,76px);line-height:.98;letter-spacing:-.045em;font-weight:900}
        .khi-login__hero h1 span{color:#5eead4}
        .khi-login__hero p{max-width:520px;margin:24px 0 0;color:rgba(255,255,255,.78);font-size:clamp(16px,1.6vw,19px);line-height:1.65}
        .khi-login__stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;max-width:620px}
        .khi-login__stat{padding:16px;border:1px solid rgba(255,255,255,.16);border-radius:18px;background:rgba(255,255,255,.09);backdrop-filter:blur(10px)}
        .khi-login__stat strong{display:block;font-size:15px}
        .khi-login__stat span{display:block;margin-top:5px;color:rgba(255,255,255,.68);font-size:13px;line-height:1.45}
        .khi-login__panel{display:flex;align-items:center;justify-content:center;padding:clamp(24px,5vw,64px)}
        .khi-login__card{width:min(100%,430px)}
        .khi-login__card h2{margin:0;font-size:clamp(30px,4vw,40px);line-height:1.08;letter-spacing:-.035em;font-weight:900}
        .khi-login__subtitle{margin:12px 0 30px;color:#64748b;font-size:16px;line-height:1.6}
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
        .khi-login__row{display:flex;align-items:center;justify-content:space-between;gap:16px;margin:4px 0 24px;font-size:14px}
        .khi-login__remember{display:inline-flex;align-items:center;gap:9px;color:#475569;cursor:pointer}
        .khi-login__remember input{width:18px;height:18px;accent-color:#0284c7}
        .khi-login__forgot{color:#0369a1;font-weight:800;text-decoration:none}
        .khi-login__forgot:hover{text-decoration:underline}
        .khi-login__submit{width:100%;padding:16px 20px;border:0;border-radius:15px;background:linear-gradient(135deg,#0369a1,#0f766e);color:#fff;font:inherit;font-size:16px;font-weight:900;cursor:pointer;box-shadow:0 14px 28px rgba(3,105,161,.24);transition:transform .18s ease,box-shadow .18s ease,filter .18s ease}
        .khi-login__submit:hover{filter:brightness(1.06);transform:translateY(-1px);box-shadow:0 18px 34px rgba(3,105,161,.28)}
        .khi-login__submit:focus-visible,.khi-login__toggle:focus-visible,.khi-login__forgot:focus-visible{outline:3px solid rgba(249,115,22,.45);outline-offset:3px}
        .khi-login__foot{margin:24px 0 0;color:#94a3b8;font-size:13px;line-height:1.6;text-align:center}
        @media(max-width:900px){.khi-login{grid-template-columns:1fr}.khi-login__brand{padding:24px}.khi-login__hero{padding:34px 0 24px}.khi-login__hero h1{font-size:clamp(38px,11vw,58px)}.khi-login__stats{display:none}.khi-login__panel{align-items:flex-start;padding:34px 24px 44px}}
        @media(max-width:480px){.khi-login__brand{padding:20px}.khi-login__divider{display:none}.khi-login__app-name{font-size:28px}.khi-login__bps{padding:8px 12px 8px 10px}.khi-login__bps img{width:52px;height:40px}.khi-login__bps-text{font-size:16px}.khi-login__hero{padding:28px 0 8px}.khi-login__hero p{font-size:15px}.khi-login__panel{padding:30px 20px 40px}.khi-login__row{align-items:flex-start;flex-direction:column;gap:12px}}
        @media(prefers-reduced-motion:reduce){.khi-login__submit,.khi-login__input{transition:none}}
    </style>

    <main class="khi-login">
        <section class="khi-login__brand" aria-label="Tentang KHI">
            <div class="khi-login__office">
                <div class="khi-login__bps">
                    <img src="{{ asset('template/images/avatars/bps.png') }}" alt="Logo BPS">
                    <div class="khi-login__bps-text">Badan Pusat Statistik<br>Kota Padang Panjang</div>
                </div>
                <div class="khi-login__app">
                    <div class="khi-login__mark"><img src="{{ asset('favicon.ico') }}" alt="Logo aplikasi KHI"></div>
                    <div class="khi-login__app-name">KHI</div>
                </div>
            </div>

            <div class="khi-login__hero">
                <div class="khi-login__eyebrow">Kerjaan Harian Ku</div>
                <h1>Kegiatan tercatat,<br><span>laporan akurat.</span></h1>
                <p>Catat kegiatan harian, pantau capaian tim, dan siapkan bahan laporan tanpa mengulang pekerjaan yang sama.</p>
            </div>

            <div class="khi-login__stats" aria-label="Manfaat KHI">
                <div class="khi-login__stat"><strong>Catat cepat</strong><span>Kegiatan harian tersimpan rapi.</span></div>
                <div class="khi-login__stat"><strong>Pantau tim</strong><span>Progres kerja terlihat jelas.</span></div>
                <div class="khi-login__stat"><strong>Siap laporan</strong><span>Rekap bulanan sampai tahunan.</span></div>
            </div>
        </section>

        <section class="khi-login__panel">
            <div class="khi-login__card">
                <h2>Selamat datang kembali</h2>
                <p class="khi-login__subtitle">Masuk dengan akun KHI untuk melanjutkan catatan kerja hari ini.</p>

                @if ($errors->any())
                    <div class="khi-login__alert khi-login__alert--error" role="alert">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if (session('status'))
                    <div class="khi-login__alert khi-login__alert--status" role="status">{{ session('status') }}</div>
                @endif

                <form method="POST" action="{{ route('login') }}">
                    @csrf

                    <div class="khi-login__field">
                        <label for="username">Username</label>
                        <input id="username" class="khi-login__input" type="text" name="username" value="{{ old('username') }}" placeholder="Masukkan username" autocomplete="username" required autofocus>
                    </div>

                    <div class="khi-login__field">
                        <label for="password">Password</label>
                        <div class="khi-login__input-wrap">
                            <input id="password" class="khi-login__input khi-login__input--password" type="password" name="password" placeholder="Masukkan password" autocomplete="current-password" required>
                            <button class="khi-login__toggle" type="button" id="toggle-password" aria-controls="password" aria-pressed="false">Lihat</button>
                        </div>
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

                    <button class="khi-login__submit" type="submit">Masuk ke KHI</button>
                </form>

                <p class="khi-login__foot">Gunakan akun resmi yang terdaftar di KHI.<br>Jangan bagikan password kepada siapa pun.</p>
            </div>
        </section>
    </main>

    <script>
        (function () {
            var password = document.getElementById('password');
            var toggle = document.getElementById('toggle-password');
            if (!password || !toggle) return;
            toggle.addEventListener('click', function () {
                var showing = password.type === 'text';
                password.type = showing ? 'password' : 'text';
                toggle.textContent = showing ? 'Lihat' : 'Sembunyi';
                toggle.setAttribute('aria-pressed', showing ? 'false' : 'true');
                password.focus();
            });
        })();
    </script>
</x-guest-layout>
