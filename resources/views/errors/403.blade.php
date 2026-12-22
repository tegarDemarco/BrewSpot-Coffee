<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><title>403 – Akses Ditolak</title>
<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
<link rel="alternate icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=2">
<link href="https://fonts.googleapis.com/css2?family=Anton&family=IBM+Plex+Mono:wght@700&family=Space+Grotesk:wght@400;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
<style>*{box-sizing:border-box;margin:0;padding:0}body{font-family:'Space Grotesk',sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#f5f5f0;text-align:center;padding:20px}
.box{max-width:440px;width:100%;padding:42px 32px;background:#fff;border-radius:0;border:2px solid #0a0a0a;box-shadow:6px 6px 0 #0a0a0a}
.icon{width:70px;height:70px;border-radius:0;border:2px solid #0a0a0a;background:#ff3b1d;color:#fff;display:inline-flex;align-items:center;justify-content:center;margin-bottom:18px;box-shadow:3px 3px 0 #0a0a0a}
h1{font-family:'Anton',sans-serif;font-size:2.2rem;font-weight:400;color:#0a0a0a;text-transform:uppercase;letter-spacing:.02em;margin-bottom:8px}
p{color:#52524c;margin-bottom:24px;font-size:.9rem;line-height:1.6}
.btn{padding:11px 22px;background:#ffe600;color:#0a0a0a;border:2px solid #0a0a0a;box-shadow:3px 3px 0 #0a0a0a;border-radius:0;font-family:'IBM Plex Mono',monospace;font-weight:700;text-transform:uppercase;text-decoration:none;font-size:.8rem;display:inline-block}</style></head>
<body><div class="box"><div class="icon"><x-icon name="ban" :size="34" /></div><h1>Akses Ditolak</h1><p>{{ $exception->getMessage() ?: 'Anda tidak memiliki izin untuk mengakses halaman ini.' }}</p><a href="{{ url()->previous() }}" class="btn">← Kembali</a></div></body></html>
