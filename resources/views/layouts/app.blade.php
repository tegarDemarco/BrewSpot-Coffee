<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title','BrewSpot') – BrewSpot</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <link rel="alternate icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Anton&family=IBM+Plex+Mono:wght@500;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Anton&family=IBM+Plex+Mono:wght@500;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet"></noscript>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
    /* ===================== DESIGN TOKENS (SWISS NEO-BRUTALISM) ===================== */
    :root {
        --ink:        #0a0a0a;
        --paper:      #f5f5f0;
        --yellow:     #ffe600;
        --red:        #ff3b1d;
        --mint:       #bbf7d0;
        --navy:       #0a0a0a;
        --navy-mid:   #1f1f1d;
        --navy-light: #272724;
        --blue:       #ff3b1d;
        --blue-mid:   #e02f14;
        --blue-soft:  #fff9c4;
        --accent:     #ffe600;
        --accent-soft:#fff9c4;
        --success:    #16a34a;
        --danger:     #ff3b1d;
        --warning:    #ffe600;
        --white:      #ffffff;
        --gray-50:    #f5f5f0;
        --gray-100:   #eaeae2;
        --gray-200:   #d4d4ca;
        --gray-300:   #b8b8ad;
        --gray-400:   #71716a;
        --gray-500:   #52524c;
        --gray-700:   #272724;
        --gray-900:   #0a0a0a;
        --sidebar-w:  246px;
        --topbar-h:   64px;
        --radius:     0px;
        --radius-lg:  0px;
        --border:     2px solid #0a0a0a;
        --shadow:     3px 3px 0 #0a0a0a;
        --shadow-md:  4px 4px 0 #0a0a0a;
        --shadow-lg:  6px 6px 0 #0a0a0a;
    }
    /* ===================== RESET ===================== */
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { scroll-behavior: smooth; }
    body { font-family: 'Space Grotesk', system-ui, -apple-system, sans-serif; background: var(--paper); color: var(--ink); min-height: 100vh; display: flex; font-size: 14px; line-height: 1.5; }
    a { text-decoration: none; color: inherit; }
    button { font-family: inherit; cursor: pointer; }
    img { max-width: 100%; }

    /* ===================== SIDEBAR ===================== */
    .sidebar {
        width: var(--sidebar-w); background: #ffffff; border-right: 2px solid var(--ink);
        height: 100vh; height: 100dvh; position: fixed; top: 0; bottom: 0; left: 0; z-index: 200;
        display: flex; flex-direction: column; overflow: hidden;
    }
    .sidebar-brand {
        padding: 16px 18px; display: flex; align-items: center; gap: 11px;
        background: var(--yellow); border-bottom: 2px solid var(--ink); flex-shrink: 0;
    }
    .brand-logo {
        width: 34px; height: 34px; flex-shrink: 0;
    }
    .brand-text h2 {
        font-family: 'Anton', 'Space Grotesk', sans-serif; font-size: 1.35rem;
        font-weight: 400; color: var(--ink); letter-spacing: .04em; line-height: 1; text-transform: uppercase;
    }
    .brand-text span {
        font-family: 'IBM Plex Mono', monospace; font-size: .62rem; color: var(--ink);
        font-weight: 700; letter-spacing: .06em; text-transform: uppercase; display: block; margin-top: 2px;
    }

    /* Nav */
    .sidebar-nav {
        flex: 1; min-height: 0; padding: 0; overflow-y: auto;
        overscroll-behavior: contain; scrollbar-width: thin;
        scrollbar-color: var(--ink) transparent;
    }
    .sidebar-nav::-webkit-scrollbar { width: 5px; }
    .sidebar-nav::-webkit-scrollbar-track { background: transparent; }
    .sidebar-nav::-webkit-scrollbar-thumb { background: var(--ink); }
    .sidebar-nav::-webkit-scrollbar-thumb:hover { background: var(--red); }
    .nav-label {
        padding: 8px 18px; font-family: 'IBM Plex Mono', monospace; font-size: .64rem; font-weight: 700;
        text-transform: uppercase; letter-spacing: .1em; color: var(--gray-500);
        background: var(--gray-50); border-bottom: 1px solid var(--ink);
    }
    .nav-link {
        display: flex; align-items: center; gap: 10px; padding: 10px 18px;
        color: var(--ink); font-size: .78rem; font-weight: 700; text-transform: uppercase; letter-spacing: .03em;
        transition: background .12s, color .12s; position: relative; border-radius: 0;
        border-bottom: 1px solid var(--gray-200);
    }
    .nav-link:hover { color: var(--ink); background: var(--yellow-soft, #fff9c4); }
    .nav-link.active {
        color: var(--ink); background: var(--yellow); font-weight: 700;
        border-left: 5px solid var(--ink); border-bottom: 1px solid var(--ink);
    }
    .nav-link svg { width: 16px; height: 16px; flex-shrink: 0; }
    .nav-badge {
        margin-left: auto; background: var(--red); color: #fff; border: 1.5px solid var(--ink);
        font-family: 'IBM Plex Mono', monospace; font-size: .6rem; font-weight: 700; padding: 1px 6px; border-radius: 0;
    }

    /* Sidebar footer */
    .sidebar-footer {
        padding: 12px 14px 14px; border-top: 2px solid var(--ink); background: var(--paper); flex-shrink: 0;
    }
    .sidebar-user {
        display: flex; align-items: center; gap: 10px; padding: 8px 10px;
        border-radius: 0; margin-bottom: 8px; background: #fff; border: 2px solid var(--ink);
        box-shadow: 2px 2px 0 var(--ink);
    }
    .user-avatar {
        width: 32px; height: 32px; border-radius: 0; border: 1.5px solid var(--ink);
        background: var(--ink); display: grid; place-items: center;
        font-family: 'IBM Plex Mono', monospace; font-size: .74rem; font-weight: 700; color: var(--yellow); flex-shrink: 0;
    }
    .user-info { flex: 1; min-width: 0; }
    .user-name { font-size: .78rem; font-weight: 700; color: var(--ink); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; text-transform: uppercase; }
    .user-role { font-family: 'IBM Plex Mono', monospace; font-size: .64rem; color: var(--gray-500); text-transform: uppercase; }
    .btn-logout {
        display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; padding: 8px 10px;
        background: #fff; border: 2px solid var(--ink); border-radius: 0; color: var(--ink);
        font-size: .74rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em;
        box-shadow: 2px 2px 0 var(--ink); transition: .12s;
    }
    .btn-logout:hover { background: var(--red); color: #fff; transform: translate(-1px, -1px); box-shadow: 3px 3px 0 var(--ink); }

    /* ===================== MAIN ===================== */
    .main { margin-left: var(--sidebar-w); flex: 1; display: flex; flex-direction: column; min-height: 100vh; }

    /* ===================== TOPBAR ===================== */
    .topbar {
        height: var(--topbar-h); background: #fff; border-bottom: 2px solid var(--ink);
        display: flex; align-items: center; padding: 0 24px; gap: 16px;
        position: sticky; top: 0; z-index: 100;
    }
    .topbar-left { flex: 1; min-width: 0; }
    .topbar-title {
        font-family: 'Anton', 'Space Grotesk', sans-serif; font-size: 1.3rem; font-weight: 400;
        color: var(--ink); letter-spacing: .03em; text-transform: uppercase; line-height: 1.1;
    }
    .topbar-sub { font-size: .73rem; color: var(--gray-500); margin-top: 2px; font-weight: 500; }
    .topbar-right { display: flex; align-items: center; gap: 10px; }
    .topbar-btn {
        width: 38px; height: 38px; border-radius: 0; background: #fff;
        border: 2px solid var(--ink); display: grid; place-items: center; color: var(--ink);
        box-shadow: 2px 2px 0 var(--ink); transition: .12s; cursor: pointer; position: relative;
    }
    .topbar-btn:hover { background: var(--yellow); color: var(--ink); transform: translate(-1px, -1px); box-shadow: 3px 3px 0 var(--ink); }
    .notif-dot {
        position: absolute; top: 5px; right: 5px; width: 7px; height: 7px;
        background: var(--red); border-radius: 0; border: 1.5px solid var(--ink);
    }
    .topbar-user {
        display: flex; align-items: center; gap: 8px; padding: 4px 10px 4px 5px;
        background: #fff; border: 2px solid var(--ink); border-radius: 0; cursor: pointer;
        box-shadow: 2px 2px 0 var(--ink);
    }
    .topbar-user .avatar {
        width: 28px; height: 28px; border-radius: 0; background: var(--ink);
        display: grid; place-items: center; font-family: 'IBM Plex Mono', monospace;
        font-size: .68rem; font-weight: 700; color: var(--yellow);
    }
    .topbar-user .uname { font-size: .78rem; font-weight: 700; color: var(--ink); text-transform: uppercase; }
    .role-badge {
        font-family: 'IBM Plex Mono', monospace; font-size: .62rem; font-weight: 700;
        padding: 2px 7px; border-radius: 0; border: 1.5px solid var(--ink);
        background: var(--ink); color: var(--yellow); text-transform: uppercase; letter-spacing: .04em;
    }
    .role-badge.driver  { background: var(--yellow); color: var(--ink); }
    .role-badge.rider   { background: var(--red); color: #fff; }
    .role-badge.barista { background: #fff; color: var(--ink); }

    /* ===================== CONTENT ===================== */
    .content { padding: 24px 26px; flex: 1; }

    /* ===================== PAGE HEADER ===================== */
    .page-header {
        display: flex; align-items: flex-end; justify-content: space-between;
        margin-bottom: 22px; padding-bottom: 14px; border-bottom: 2px solid var(--ink); gap: 12px; flex-wrap: wrap;
    }
    .page-header h1 {
        font-family: 'Anton', 'Space Grotesk', sans-serif; font-size: 2rem; font-weight: 400;
        color: var(--ink); line-height: 1; letter-spacing: .02em; text-transform: uppercase;
    }
    .page-header p { font-size: .8rem; color: var(--gray-500); margin-top: 5px; font-weight: 500; }

    /* ===================== STAT CARDS ===================== */
    .stat-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 16px; margin-bottom: 22px; }
    .stat-card {
        background: #fff; border-radius: 0; border: 2px solid var(--ink);
        padding: 18px 18px 16px; box-shadow: var(--shadow-md); position: relative; overflow: hidden;
    }
    .stat-card::before {
        content: ''; position: absolute; right: 0; top: 0;
        width: 14px; height: 14px; border-left: 2px solid var(--ink); border-bottom: 2px solid var(--ink);
    }
    .stat-card.blue::before   { background: var(--yellow); }
    .stat-card.green::before  { background: var(--mint); }
    .stat-card.orange::before { background: var(--red); }
    .stat-card.purple::before { background: var(--ink); }
    .stat-icon {
        width: 40px; height: 40px; border-radius: 0; border: 2px solid var(--ink);
        display: grid; place-items: center; margin-bottom: 12px;
    }
    .stat-card.blue .stat-icon   { background: var(--yellow); color: var(--ink); }
    .stat-card.green .stat-icon  { background: var(--mint); color: var(--ink); }
    .stat-card.orange .stat-icon { background: var(--red); color: #fff; }
    .stat-card.purple .stat-icon { background: var(--ink); color: var(--yellow); }
    .stat-value {
        font-family: 'Anton', 'Space Grotesk', sans-serif; font-size: 1.7rem; font-weight: 400;
        color: var(--ink); line-height: 1.05; letter-spacing: .02em; font-variant-numeric: tabular-nums;
    }
    .stat-label {
        font-family: 'IBM Plex Mono', monospace; font-size: .68rem; color: var(--gray-500);
        font-weight: 700; margin-top: 6px; text-transform: uppercase; letter-spacing: .05em;
    }
    .stat-trend { font-family: 'IBM Plex Mono', monospace; font-size: .68rem; font-weight: 700; margin-top: 6px; display: flex; align-items: center; gap: 3px; }
    .stat-trend.up { color: #15803d; }
    .stat-trend.down { color: var(--red); }

    /* ===================== CARDS ===================== */
    .card { background: #fff; border-radius: 0; border: 2px solid var(--ink); box-shadow: var(--shadow-md); overflow: hidden; }
    .card-header {
        padding: 13px 18px; border-bottom: 2px solid var(--ink); background: #fff;
        display: flex; align-items: center; justify-content: space-between; gap: 10px;
    }
    .card-header h3 { font-size: .86rem; font-weight: 700; color: var(--ink); text-transform: uppercase; letter-spacing: .04em; }
    .card-body { padding: 18px; }

    /* ===================== GRID LAYOUTS ===================== */
    .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
    .grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 18px; }
    .grid-col-7-5 { display: grid; grid-template-columns: 7fr 5fr; gap: 18px; }
    .grid-col-6-6 { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
    @media(max-width: 1100px) { .grid-2, .grid-3, .grid-col-7-5, .grid-col-6-6 { grid-template-columns: 1fr; } }

    /* ===================== BADGES ===================== */
    .badge {
        padding: 3px 8px; border-radius: 0; border: 1.5px solid var(--ink);
        font-family: 'IBM Plex Mono', monospace; font-size: .64rem; font-weight: 700;
        text-transform: uppercase; letter-spacing: .04em;
        display: inline-flex; align-items: center; gap: 4px; white-space: nowrap;
    }
    .badge-green  { background: var(--mint); color: var(--ink); }
    .badge-blue   { background: var(--yellow); color: var(--ink); }
    .badge-red    { background: var(--red); color: #fff; }
    .badge-orange { background: #fed7aa; color: var(--ink); }
    .badge-gray   { background: var(--gray-100); color: var(--ink); }
    .badge-navy   { background: var(--ink); color: var(--yellow); }

    /* ===================== BUTTONS ===================== */
    .btn {
        padding: 9px 16px; border-radius: 0; font-size: .76rem; font-weight: 700;
        text-transform: uppercase; letter-spacing: .04em; cursor: pointer;
        border: 2px solid var(--ink); box-shadow: 2px 2px 0 var(--ink);
        transition: all .12s; display: inline-flex; align-items: center; gap: 7px; white-space: nowrap;
    }
    .btn:hover { transform: translate(-1px, -1px); box-shadow: 4px 4px 0 var(--ink); }
    .btn-primary { background: var(--yellow); color: var(--ink); }
    .btn-primary:hover { background: #f5dc00; color: var(--ink); }
    .btn-blue { background: var(--ink); color: #fff; }
    .btn-blue:hover { background: var(--red); color: #fff; }
    .btn-success { background: #16a34a; color: #fff; }
    .btn-success:hover { background: #15803d; color: #fff; }
    .btn-danger { background: var(--red); color: #fff; }
    .btn-danger:hover { background: #dc2626; color: #fff; }
    .btn-outline { background: #fff; color: var(--ink); border: 2px solid var(--ink); }
    .btn-outline:hover { background: var(--yellow); color: var(--ink); }
    .btn-ghost { background: transparent; color: var(--ink); border: 1.5px solid transparent; box-shadow: none; }
    .btn-ghost:hover { background: var(--yellow); border-color: var(--ink); box-shadow: 2px 2px 0 var(--ink); transform: translate(-1px, -1px); }
    .btn-sm { padding: 6px 12px; font-size: .72rem; border-radius: 0; }
    .btn-xs { padding: 4px 9px; font-size: .68rem; border-radius: 0; }

    /* ===================== FORMS ===================== */
    .form-group { margin-bottom: 18px; }
    .form-label {
        display: block; font-family: 'IBM Plex Mono', monospace; font-size: .72rem; font-weight: 700;
        color: var(--ink); margin-bottom: 6px; text-transform: uppercase; letter-spacing: .04em;
    }
    .form-control {
        width: 100%; padding: 10px 12px; border: 2px solid var(--ink);
        border-radius: 0; font-size: .85rem; font-family: inherit; transition: .12s;
        background: #fff; color: var(--ink);
    }
    .form-control:focus { outline: none; border-color: var(--ink); background: #fffef5; box-shadow: 3px 3px 0 var(--yellow); }
    .form-control::placeholder { color: var(--gray-400); }
    select.form-control { cursor: pointer; }
    textarea.form-control { resize: vertical; min-height: 90px; }
    .form-hint { font-size: .72rem; color: var(--gray-500); margin-top: 4px; }
    .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }

    /* ===================== ALERTS ===================== */
    .alert {
        padding: 12px 16px; border-radius: 0; border: 2px solid var(--ink);
        box-shadow: 3px 3px 0 var(--ink); font-size: .82rem; font-weight: 600;
        margin-bottom: 18px; display: flex; align-items: flex-start; gap: 10px;
    }
    .alert-success { background: var(--mint); color: var(--ink); }
    .alert-danger { background: var(--red); color: #fff; }
    .alert-warning { background: var(--yellow); color: var(--ink); }
    .alert-info { background: #fff; color: var(--ink); }

    /* ===================== TABLE ===================== */
    .table-wrap { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; font-size: .825rem; }
    thead th {
        background: var(--ink); padding: 11px 16px; text-align: left;
        font-family: 'IBM Plex Mono', monospace; font-size: .66rem; font-weight: 700; color: #fff;
        text-transform: uppercase; letter-spacing: .08em; white-space: nowrap;
        border-bottom: 2px solid var(--ink);
    }
    tbody td { padding: 12px 16px; border-bottom: 1px solid var(--gray-200); vertical-align: middle; }
    tbody tr:last-child td { border-bottom: none; }
    tbody tr:hover { background: #fffef0; }

    /* ===================== PAGINATION ===================== */
    .pagination { display: flex; gap: 5px; align-items: center; justify-content: flex-end; margin-top: 16px; }
    .page-link {
        padding: 6px 11px; border-radius: 0; font-family: 'IBM Plex Mono', monospace; font-size: .75rem;
        font-weight: 700; border: 2px solid var(--ink); background: #fff; color: var(--ink); transition: .12s;
    }
    .page-link:hover, .page-link.active { background: var(--yellow); color: var(--ink); box-shadow: 2px 2px 0 var(--ink); }

    /* ===================== RUTE STEPS ===================== */
    .rute-steps { display: flex; flex-direction: column; gap: 0; }
    .rute-step { display: flex; gap: 14px; position: relative; }
    .rute-step:not(:last-child)::before { content: ''; position: absolute; left: 15px; top: 38px; bottom: -4px; width: 2px; background: var(--ink); }
    .step-num {
        width: 32px; height: 32px; border-radius: 0; background: #fff; color: var(--ink);
        font-family: 'IBM Plex Mono', monospace; font-weight: 700; font-size: .78rem;
        display: grid; place-items: center; flex-shrink: 0; margin-top: 6px; border: 2px solid var(--ink);
    }
    .step-num.done { background: var(--mint); color: var(--ink); border-color: var(--ink); }
    .step-num.active { background: var(--red); color: #fff; border-color: var(--ink); }
    .step-body { flex: 1; padding: 8px 0 18px; }
    .step-body h4 { font-size: .875rem; font-weight: 700; color: var(--ink); text-transform: uppercase; }
    .step-body p { font-size: .78rem; color: var(--gray-500); margin-top: 2px; }

    /* ===================== SPECIAL: ACTIVE KUNJUNGAN ===================== */
    .kunjungan-hero {
        background: var(--ink); border: 2px solid var(--ink); box-shadow: 6px 6px 0 var(--yellow);
        border-radius: 0; padding: 22px 24px; color: #fff;
        position: relative; overflow: hidden; margin-bottom: 22px;
    }
    .kunjungan-hero .kj-status {
        font-family: 'IBM Plex Mono', monospace; font-size: .68rem; font-weight: 700;
        letter-spacing: .1em; color: var(--yellow); margin-bottom: 6px; text-transform: uppercase;
    }
    .kunjungan-hero h2 {
        font-family: 'Anton', 'Space Grotesk', sans-serif; font-size: 1.6rem; font-weight: 400;
        letter-spacing: .02em; text-transform: uppercase; margin-bottom: 3px;
    }
    .kunjungan-hero p { font-size: .8rem; opacity: .82; }

    /* ===================== TIPS CARD ===================== */
    .tips-card {
        background: var(--yellow); border: 2px solid var(--ink); box-shadow: 5px 5px 0 var(--ink);
        border-radius: 0; padding: 18px 20px; color: var(--ink);
        display: flex; align-items: center; gap: 16px; margin-top: 20px;
    }
    .tips-icon {
        width: 44px; height: 44px; border: 2px solid var(--ink); background: #fff; color: var(--ink);
        display: grid; place-items: center; flex-shrink: 0;
    }
    .tips-body { flex: 1; }
    .tips-body h4 { font-size: .88rem; font-weight: 700; text-transform: uppercase; letter-spacing: .03em; margin-bottom: 3px; }
    .tips-body p { font-size: .79rem; line-height: 1.5; }

    /* ===================== EMPTY STATE ===================== */
    .empty-state { text-align: center; padding: 44px 20px; color: var(--gray-500); }
    .empty-state .ei {
        width: 56px; height: 56px; border-radius: 0; border: 2px solid var(--ink);
        background: var(--yellow); color: var(--ink); display: inline-flex; align-items: center; justify-content: center; margin: 0 auto 12px;
    }
    .empty-state p { font-size: .85rem; font-weight: 600; }

    /* ===================== LOCATION CARD (BRUTALIST GRID) ===================== */
    .lokasi-list-item {
        display: flex; align-items: center; gap: 12px; padding: 12px;
        border: 2px solid var(--ink); border-radius: 0; margin-bottom: 10px;
        background: #fff; transition: .12s;
    }
    .lokasi-list-item:hover { background: #fffef0; box-shadow: 3px 3px 0 var(--ink); transform: translate(-1px, -1px); }
    .lokasi-thumb {
        width: 48px; height: 48px; border-radius: 0; border: 2px solid var(--ink); background: var(--yellow);
        color: var(--ink); display: grid; place-items: center; flex-shrink: 0;
    }
    .lokasi-info { flex: 1; }
    .lokasi-info strong { font-size: .86rem; font-weight: 700; display: block; text-transform: uppercase; }
    .lokasi-info span { font-size: .75rem; color: var(--gray-500); }

    /* ===================== INPUT GROUP ===================== */
    .input-group { position: relative; }
    .input-group .form-control { padding-left: 36px; }
    .input-group .ig-icon { position: absolute; left: 11px; top: 50%; transform: translateY(-50%); color: var(--ink); font-size: .9rem; }

    /* ===================== EXPORT / ACTION BAR ===================== */
    .action-bar { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }

    /* ===================== SCROLLBAR ===================== */
    ::-webkit-scrollbar { width: 6px; height: 6px; }
    ::-webkit-scrollbar-track { background: var(--paper); }
    ::-webkit-scrollbar-thumb { background: var(--ink); }

    @media(max-width:768px) {
        .sidebar { transform: translateX(-100%); }
        .main { margin-left: 0; }
        .content { padding: 16px; }
    }
    .notif-dropdown {
        display: none; position: absolute; right: 0; top: 46px; width: 340px;
        background: #fff; border: 2px solid var(--ink); border-radius: 0;
        box-shadow: var(--shadow-lg); z-index: 999; overflow: hidden;
    }
    .notif-dropdown.open { display: block; }
    </style>
    @stack('styles')
</head>
<body>
<!-- ========== SIDEBAR ========== -->
<aside class="sidebar">
    <div class="sidebar-brand">
        <!-- SVG LOGO: Swiss Ink Pin + Coffee Bean -->
        <svg class="brand-logo" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M18 3C11.925 3 7 7.925 7 14C7 21.2 18 33 18 33C18 33 29 21.2 29 14C29 7.925 24.075 3 18 3Z" fill="#0a0a0a"/>
            <ellipse cx="18" cy="14" rx="5.2" ry="6.5" transform="rotate(-18 18 14)" fill="#ffe600"/>
            <path d="M16.2 8.2C18.2 11.5 17.8 16.5 19.8 19.8" stroke="#0a0a0a" stroke-width="1.6" stroke-linecap="round"/>
        </svg>
        <div class="brand-text">
            <h2>BREWSPOT.</h2>
            <span>coffee | on the move</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        @auth
        @if(auth()->user()->isOwner())
            <div class="nav-label">Main Menu</div>
            <a href="{{ route('owner.dashboard') }}" class="nav-link {{ request()->routeIs('owner.dashboard') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                Dashboard
            </a>
            <a href="{{ route('owner.menu.index') }}" class="nav-link {{ request()->routeIs('owner.menu.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2z"/><path d="M12 6v6l4 2"/></svg>
                Menu
            </a>
            <a href="{{ route('owner.bahanbaku.index') }}" class="nav-link {{ request()->routeIs('owner.bahanbaku.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                Bahan Baku
            </a>
            <a href="{{ route('owner.lokasi.index') }}" class="nav-link {{ request()->routeIs('owner.lokasi.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                Titik Mangkal
            </a>
            <a href="{{ route('owner.rute.index') }}" class="nav-link {{ request()->routeIs('owner.rute.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                Rute & Jadwal
            </a>
            <a href="{{ route('owner.transaksi.index') }}" class="nav-link {{ request()->routeIs('owner.transaksi.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                Transaksi
            </a>
            <a href="{{ route('owner.laporan.index') }}" class="nav-link {{ request()->routeIs('owner.laporan.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                Laporan
            </a>
            <a href="{{ route('owner.rekap.index') }}" class="nav-link {{ request()->routeIs('owner.rekap.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                Rekap Penjualan
            </a>
            <div class="nav-label">Lainnya</div>
            <a href="{{ route('owner.driver.index') }}" class="nav-link {{ request()->routeIs('owner.driver.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                Driver
            </a>
            <a href="{{ route('owner.rider.index') }}" class="nav-link {{ request()->routeIs('owner.rider.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                Rider
            </a>
            <a href="{{ route('owner.barista.index') }}" class="nav-link {{ request()->routeIs('owner.barista.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8h1a4 4 0 0 1 0 8h-1"/><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/><line x1="6" y1="1" x2="6" y2="4"/><line x1="10" y1="1" x2="10" y2="4"/><line x1="14" y1="1" x2="14" y2="4"/></svg>
                Barista
            </a>
            <a href="{{ route('owner.produksi.index') }}" class="nav-link {{ request()->routeIs('owner.produksi.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6"/><path d="M9 16h6"/></svg>
                Produksi Barista
            </a>
            <a href="{{ route('owner.restock.index') }}" class="nav-link {{ request()->routeIs('owner.restock.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
                Restock Lapangan
            </a>
            <a href="{{ route('owner.kunjungan.index') }}" class="nav-link {{ request()->routeIs('owner.kunjungan.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                Kunjungan
            </a>
            <a href="{{ route('owner.pengaturan') }}" class="nav-link {{ request()->routeIs('owner.pengaturan') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                Pengaturan
            </a>
        @elseif(auth()->user()->isRider())
            <div class="nav-label">Menu Rider</div>
            <a href="{{ route('rider.dashboard') }}" class="nav-link {{ request()->routeIs('rider.dashboard') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                Dashboard
            </a>
            <a href="{{ route('rider.restock.index') }}" class="nav-link {{ request()->routeIs('rider.restock.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                Antrian Restock
            </a>
            <a href="{{ route('rider.peta') }}" class="nav-link {{ request()->routeIs('rider.peta') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                Peta Driver Lapangan
            </a>
            <a href="{{ route('rider.riwayat') }}" class="nav-link {{ request()->routeIs('rider.riwayat') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                Riwayat Pengantaran
            </a>
        @elseif(auth()->user()->isBarista())
            <div class="nav-label">Menu Barista</div>
            <a href="{{ route('barista.dashboard') }}" class="nav-link {{ request()->routeIs('barista.dashboard') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
                Dashboard
            </a>
            <a href="{{ route('barista.produksi.index') }}" class="nav-link {{ request()->routeIs('barista.produksi.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8h1a4 4 0 0 1 0 8h-1"/><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/><line x1="6" y1="1" x2="6" y2="4"/><line x1="10" y1="1" x2="10" y2="4"/><line x1="14" y1="1" x2="14" y2="4"/></svg>
                Produksi Produk
            </a>
            <a href="{{ route('barista.stok') }}" class="nav-link {{ request()->routeIs('barista.stok') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
                Stok & Kebutuhan
            </a>
        @else
            <div class="nav-label">Main Menu</div>
            <a href="{{ route('driver.dashboard') }}" class="nav-link {{ request()->routeIs('driver.dashboard') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                Dashboard
            </a>
            <a href="{{ route('driver.rute.index') }}" class="nav-link {{ request()->routeIs('driver.rute.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                Rute Saya
            </a>
            <a href="{{ route('driver.kunjungan.aktif') }}" class="nav-link {{ request()->routeIs('driver.kunjungan.aktif') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                Kunjungan Aktif
            </a>
            <a href="{{ route('driver.restock.index') }}" class="nav-link {{ request()->routeIs('driver.restock.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                Request Restock
            </a>
            <a href="{{ route('driver.riwayat') }}" class="nav-link {{ request()->routeIs('driver.riwayat') || request()->routeIs('driver.kunjungan.show') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                Riwayat Transaksi
            </a>
        @endif
        @endauth
    </nav>

    <div class="sidebar-footer">
        @auth
        <div class="sidebar-user">
            <div class="user-avatar">{{ strtoupper(substr(auth()->user()->name,0,2)) }}</div>
            <div class="user-info">
                <div class="user-name">{{ Str::limit(auth()->user()->name, 16) }}</div>
                <div class="user-role">{{ ucfirst(auth()->user()->role) }}</div>
            </div>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn-logout">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                Logout
            </button>
        </form>
        @endauth
    </div>
</aside>

<!-- ========== MAIN ========== -->
<div class="main">
    <header class="topbar">
        <div class="topbar-left">
            <div class="topbar-title">@yield('page-title', 'BrewSpot')</div>
            <div class="topbar-sub">@yield('page-sub', '')</div>
        </div>
        <div class="topbar-right">
            @auth
            <button type="button" id="topbarAiBtn" class="topbar-btn" title="Tanya Brew.AI" aria-label="Buka Brew.AI" style="background:var(--yellow);border:2px solid var(--ink);box-shadow:2px 2px 0 var(--ink)">
                <x-brewai-avatar :size="24" :animated="true" />
            </button>
            @php
                $navNotifs = \App\Models\AppNotification::where('user_id', auth()->id())
                    ->orderByDesc('created_at')->limit(8)->get();
                $unreadNotifCount = \App\Models\AppNotification::where('user_id', auth()->id())
                    ->where('is_read', false)->count();
            @endphp
            <div style="position:relative" id="notifWrapper">
                <button type="button" class="topbar-btn" onclick="document.getElementById('notifDropdown').classList.toggle('open')" title="Notifikasi" style="position:relative">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                    @if($unreadNotifCount > 0)
                    <span style="position:absolute;top:-6px;right:-6px;min-width:18px;height:18px;padding:0 4px;border-radius:0;background:var(--red);color:#fff;font-family:'IBM Plex Mono',monospace;font-size:.62rem;font-weight:700;display:grid;place-items:center;border:1.5px solid var(--ink)">{{ $unreadNotifCount > 9 ? '9+' : $unreadNotifCount }}</span>
                    @endif
                </button>
                <div id="notifDropdown" class="notif-dropdown">
                    <div style="padding:12px 16px;border-bottom:2px solid var(--ink);background:var(--yellow);display:flex;align-items:center;justify-content:space-between">
                        <strong style="font-size:.82rem;color:var(--ink);text-transform:uppercase;letter-spacing:.04em">Notifikasi @if($unreadNotifCount > 0)<span class="badge badge-navy" style="margin-left:4px">{{ $unreadNotifCount }} baru</span>@endif</strong>
                        @if($unreadNotifCount > 0)
                        <form method="POST" action="{{ route('notifications.read-all') }}">
                            @csrf
                            <button type="submit" style="background:#fff;border:1.5px solid var(--ink);padding:2px 8px;color:var(--ink);font-family:'IBM Plex Mono',monospace;font-size:.68rem;font-weight:700;text-transform:uppercase;cursor:pointer">Tandai dibaca</button>
                        </form>
                        @endif
                    </div>
                    <div style="max-height:320px;overflow-y:auto">
                        @forelse($navNotifs as $nf)
                        <form method="POST" action="{{ route('notifications.read', $nf) }}" style="margin:0">
                            @csrf
                            <button type="submit" style="width:100%;text-align:left;background:{{ $nf->is_read ? '#fff' : '#fffbeb' }};border:none;border-bottom:1px solid var(--gray-200);padding:11px 16px;display:flex;gap:10px;align-items:flex-start;cursor:pointer;transition:.12s" onmouseover="this.style.background='#fff9c4'" onmouseout="this.style.background='{{ $nf->is_read ? '#fff' : '#fffbeb' }}'">
                                <span style="width:30px;height:30px;border-radius:0;border:1.5px solid var(--ink);background:{{ $nf->type === 'warning' ? 'var(--yellow)' : ($nf->type === 'success' ? 'var(--mint)' : '#fff') }};color:var(--ink);display:grid;place-items:center;flex-shrink:0"><x-icon :name="$nf->icon ?: 'bell'" :size="15" /></span>
                                <div style="flex:1;min-width:0">
                                    <div style="display:flex;justify-content:space-between;align-items:center;gap:6px">
                                        <span style="font-size:.78rem;font-weight:700;color:var(--ink)">{{ $nf->title }}</span>
                                        @if(!$nf->is_read)<span style="width:8px;height:8px;border-radius:0;background:var(--red);border:1px solid var(--ink);flex-shrink:0"></span>@endif
                                    </div>
                                    <div style="font-size:.73rem;color:var(--gray-500);margin-top:2px;line-height:1.35">{{ $nf->message }}</div>
                                    <div style="font-family:'IBM Plex Mono',monospace;font-size:.64rem;color:var(--gray-400);margin-top:3px">{{ $nf->created_at->diffForHumans() }}</div>
                                </div>
                            </button>
                        </form>
                        @empty
                        <div style="padding:28px 16px;text-align:center;color:var(--gray-500);font-size:.8rem;display:flex;flex-direction:column;align-items:center;gap:8px">
                            <span style="width:40px;height:40px;border-radius:0;border:2px solid var(--ink);background:var(--yellow);display:grid;place-items:center;color:var(--ink)"><x-icon name="bell" :size="18" /></span>
                            <span>Belum ada notifikasi</span>
                        </div>
                        @endforelse
                    </div>
                </div>
            </div>
            <div class="topbar-user">
                <div class="avatar">{{ strtoupper(substr(auth()->user()->name,0,2)) }}</div>
                <span class="uname">{{ Str::words(auth()->user()->name, 1, '') }}</span>
                <span class="role-badge {{ auth()->user()->isDriver() ? 'driver' : (auth()->user()->isRider() ? 'rider' : (auth()->user()->isBarista() ? 'barista' : '')) }}">{{ auth()->user()->isOwner() ? 'Pemilik Usaha' : (auth()->user()->isRider() ? 'Rider' : (auth()->user()->isBarista() ? 'Barista' : 'Driver')) }}</span>
            </div>
            @endauth
        </div>
    </header>

    <div class="content">
        @if(session('success'))
        <div class="alert alert-success">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
            {{ session('success') }}
        </div>
        @endif
        @if(session('error') || $errors->has('error'))
        <div class="alert alert-danger">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            {{ session('error') ?? $errors->first('error') }}
        </div>
        @endif
        @if($errors->any() && !$errors->has('error'))
        <div class="alert alert-danger">
            <div>
                <strong>Terdapat kesalahan:</strong>
                <ul style="margin-top:6px;padding-left:18px">
                    @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                </ul>
            </div>
        </div>
        @endif

        @yield('content')
    </div>
</div>
<script>
document.addEventListener('click', function(e) {
    const w = document.getElementById('notifWrapper');
    const d = document.getElementById('notifDropdown');
    if (w && d && !w.contains(e.target)) {
        d.classList.remove('open');
    }
});
</script>
@auth
@include('components.chatbot-widget')
@endauth
@stack('scripts')
</body>
</html>
