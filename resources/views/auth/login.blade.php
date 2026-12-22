<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Login – BrewSpot</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <link rel="alternate icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Anton&family=IBM+Plex+Mono:wght@500;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Anton&family=IBM+Plex+Mono:wght@500;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet"></noscript>
    <style>
    *{box-sizing:border-box;margin:0;padding:0}
    :root{--ink:#0a0a0a;--paper:#f5f5f0;--yellow:#ffe600;--red:#ff3b1d;--gray:#52524c}
    body{font-family:'Space Grotesk',system-ui,sans-serif;min-height:100vh;display:flex;flex-direction:column;background:var(--paper);color:var(--ink)}
    .brut-topbar{display:grid;grid-template-columns:180px 1fr 180px;border-bottom:2px solid var(--ink);background:#fff}
    .brut-tb-cell{padding:14px 20px;border-right:2px solid var(--ink);display:flex;align-items:center;gap:10px}
    .brut-tb-cell:last-child{border-right:none;background:var(--yellow);justify-content:space-between;font-family:'IBM Plex Mono',monospace;font-size:.74rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em}
    .brut-wordmark{font-family:'Anton',sans-serif;font-size:1.75rem;letter-spacing:.03em;line-height:1;text-transform:uppercase}
    .brut-subtag{font-family:'IBM Plex Mono',monospace;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--gray)}
    .split{flex:1;display:flex;min-height:0}
    .left{flex:1.15;display:flex;flex-direction:column;justify-content:space-between;background:#fff;border-right:2px solid var(--ink)}
    .left-hero{padding:44px 48px;display:flex;flex-direction:column;justify-content:center;flex:1;gap:22px}
    .hero-top-row{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap}
    .pill-tag{display:inline-flex;align-items:center;gap:8px;padding:6px 12px;border:2px solid var(--ink);background:var(--yellow);color:var(--ink);font-family:'IBM Plex Mono',monospace;font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em}
    .pill-dot{width:8px;height:8px;background:var(--red);border:1.5px solid var(--ink)}
    .hero-badge-red{width:54px;height:54px;background:var(--red);border:2px solid var(--ink);display:grid;place-items:center;box-shadow:3px 3px 0 var(--ink);flex-shrink:0}
    .left-main h2{font-family:'Anton',sans-serif;font-size:clamp(2.8rem,5.2vw,4.6rem);font-weight:400;color:var(--ink);line-height:.94;letter-spacing:.01em;text-transform:uppercase;max-width:560px;margin-bottom:18px}
    .left-main h2 span{display:inline-block;background:var(--yellow);padding:2px 10px;border:2px solid var(--ink);margin-top:6px}
    .left-main p{font-size:.95rem;color:var(--gray);max-width:460px;line-height:1.6;font-weight:500}
    .left-band{display:grid;grid-template-columns:1fr 1fr 1fr;border-top:2px solid var(--ink)}
    .band-cell{padding:16px 20px;border-right:2px solid var(--ink);font-family:'IBM Plex Mono',monospace;font-size:.74rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;display:flex;align-items:center;justify-content:space-between;background:#fff}
    .band-cell:nth-child(2){background:var(--red);color:#fff}
    .band-cell:last-child{border-right:none;background:var(--yellow);color:var(--ink)}
    .right{width:460px;background:var(--paper);display:flex;flex-direction:column;justify-content:center;padding:44px 42px}
    .login-card{background:#fff;border:2px solid var(--ink);box-shadow:6px 6px 0 var(--ink);padding:34px 30px}
    .login-kicker{font-family:'IBM Plex Mono',monospace;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--red);margin-bottom:6px}
    .right h3{font-family:'Anton',sans-serif;font-size:2.1rem;font-weight:400;color:var(--ink);letter-spacing:.02em;text-transform:uppercase;line-height:1;margin-bottom:6px}
    .right .sub{font-size:.84rem;color:var(--gray);margin-bottom:26px;font-weight:500}
    .form-group{margin-bottom:18px}
    label{display:block;font-family:'IBM Plex Mono',monospace;font-size:.72rem;font-weight:700;color:var(--ink);margin-bottom:6px;text-transform:uppercase;letter-spacing:.05em}
    .input-wrap{position:relative}
    .input-wrap input{width:100%;padding:12px 14px 12px 40px;border:2px solid var(--ink);border-radius:0;font-size:.875rem;font-family:inherit;transition:.12s;color:var(--ink);background:#fff}
    .input-wrap input:focus{outline:none;background:#fffef5;box-shadow:3px 3px 0 var(--yellow)}
    .input-wrap .i-icon{position:absolute;left:13px;top:50%;transform:translateY(-50%);color:var(--ink);width:16px;height:16px}
    .eye-btn{position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--ink);cursor:pointer;padding:4px;display:grid;place-items:center}
    .remember-row{display:flex;align-items:center;justify-content:space-between;margin:14px 0 22px;font-size:.8rem;color:var(--gray)}
    .remember-row label{font-family:'Space Grotesk',sans-serif;font-weight:600;text-transform:none;letter-spacing:0;display:flex;align-items:center;gap:8px;cursor:pointer;margin:0}
    .remember-row input[type=checkbox]{width:16px;height:16px;accent-color:var(--ink)}
    .btn-login{width:100%;padding:14px 18px;background:var(--yellow);color:var(--ink);border:2px solid var(--ink);border-radius:0;font-family:'IBM Plex Mono',monospace;font-size:.88rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;cursor:pointer;box-shadow:4px 4px 0 var(--ink);transition:.12s;display:flex;align-items:center;justify-content:space-between}
    .btn-login:hover{background:#f2da00;transform:translate(-2px,-2px);box-shadow:6px 6px 0 var(--ink)}
    .err-box{background:var(--red);border:2px solid var(--ink);box-shadow:3px 3px 0 var(--ink);border-radius:0;padding:11px 14px;font-size:.8rem;font-weight:600;color:#fff;margin-bottom:18px}
    @media(max-width:900px){.brut-topbar{grid-template-columns:1fr 1fr}.brut-tb-cell:nth-child(2){display:none}.left{display:none}.right{width:100%;padding:28px 20px}}
    </style>
</head>
<body>
<header class="brut-topbar">
    <div class="brut-tb-cell">
        <svg width="26" height="26" viewBox="0 0 36 36" fill="none"><path d="M18 3C11.925 3 7 7.925 7 14C7 21.2 18 33 18 33C18 33 29 21.2 29 14C29 7.925 24.075 3 18 3Z" fill="#0a0a0a"/><ellipse cx="18" cy="14" rx="5.2" ry="6.5" transform="rotate(-18 18 14)" fill="#ffe600"/><path d="M16.2 8.2C18.2 11.5 17.8 16.5 19.8 19.8" stroke="#0a0a0a" stroke-width="1.6" stroke-linecap="round"/></svg>
        <span class="brut-wordmark">BREWSPOT.</span>
    </div>
    <div class="brut-tb-cell">
        <span class="brut-subtag">MOBILE COFFEE OPERATIONS • KABUPATEN WONOSOBO</span>
    </div>
    <div class="brut-tb-cell">
        <span>COFFEE ON THE MOVE</span>
        <span>↗</span>
    </div>
</header>

<div class="split">
    <div class="left">
        <div class="left-hero">
            <div class="hero-top-row">
                <div class="pill-tag"><span class="pill-dot"></span> BrewSpot System ({{ now()->year }})</div>
                <div class="hero-badge-red" aria-hidden="true">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#0a0a0a" stroke-width="2"><path d="M18 8h1a4 4 0 0 1 0 8h-1"/><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/><line x1="6" y1="1" x2="6" y2="4"/><line x1="10" y1="1" x2="10" y2="4"/><line x1="14" y1="1" x2="14" y2="4"/></svg>
                </div>
            </div>
            <div class="left-main">
                <h2>STAY CAFFEINATED, <span>KEEP MOVING.</span></h2>
                <p>Ngopi sat-set, rute anti ribet. Pantau titik mangkal, produksi barista, pengantaran rider, driver lapangan, dan penjualan harian dalam satu grid kendali.</p>
            </div>
        </div>
        <div class="left-band">
            <div class="band-cell"><span>01 / SMART ROUTE</span><span>→</span></div>
            <div class="band-cell"><span>02 / LIVE SALES</span><span>→</span></div>
            <div class="band-cell"><span>03 / ZERO RIBET</span><span>●</span></div>
        </div>
    </div>

    <div class="right">
        <div class="login-card">
            <div class="login-kicker">// PORTAL AKSES BREWSPOT</div>
            <h3>WELCOME BACK</h3>
            <p class="sub">Masuk ke akun BrewSpot kamu untuk lanjut.</p>

            @if($errors->any())
            <div class="err-box">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login.post') }}">
                @csrf
                <div class="form-group">
                    <label>Email</label>
                    <div class="input-wrap">
                        <svg class="i-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                        <input type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required autofocus>
                    </div>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <div class="input-wrap">
                        <svg class="i-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        <input type="password" id="passwordInput" name="password" placeholder="Masukkan password" style="padding-right:38px" required>
                        <button type="button" class="eye-btn" onclick="const p=document.getElementById('passwordInput');p.type=p.type==='password'?'text':'password'" title="Tampilkan/Sembunyikan Password">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>
                <div class="remember-row">
                    <label><input type="checkbox" name="remember"> Ingat saya</label>
                </div>
                <button type="submit" class="btn-login"><span>MASUK</span><span>↗</span></button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
