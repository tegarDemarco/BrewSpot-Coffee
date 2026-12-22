@php
    $chatbotModels = config('services.openrouter.models', []);
    $chatbotDefaultModel = config('services.openrouter.default_model', 'openrouter/free');
    $chatbotUser = auth()->user();
    $isOwner = $chatbotUser->isOwner();
    $isRider = $chatbotUser->isRider();
    $isBarista = $chatbotUser->isBarista();
    $roleBadgeText = $isOwner ? 'Owner' : ($isRider ? 'Rider' : ($isBarista ? 'Barista' : 'Driver'));
    $firstName = Str::words($chatbotUser->name, 1, '');

    $quickCards = $isOwner
        ? [
            ['prompt' => 'Ringkasan penjualan hari ini & bulan ini', 'icon' => 'bar-chart'],
            ['prompt' => 'Bahan baku & stok produksi apa yang menipis?', 'icon' => 'package'],
            ['prompt' => 'Cek status restock lapangan & rider', 'icon' => 'truck'],
            ['prompt' => 'Cek produksi barista & kunjungan aktif', 'icon' => 'coffee'],
        ]
        : ($isRider
            ? [
                ['prompt' => 'Ada permintaan restock yang menunggu?', 'icon' => 'package'],
                ['prompt' => 'Cek tugas pengantaran aktif saya', 'icon' => 'truck'],
                ['prompt' => 'Di mana saja posisi driver aktif sekarang?', 'icon' => 'map-pin'],
                ['prompt' => 'Panduan alur ambil hingga selesai restock', 'icon' => 'clipboard'],
            ]
            : ($isBarista
                ? [
                    ['prompt' => 'Menu apa yang stok produksinya menipis?', 'icon' => 'coffee'],
                    ['prompt' => 'Ada permintaan restock produk dari driver?', 'icon' => 'truck'],
                    ['prompt' => 'Ringkasan produksi saya hari ini', 'icon' => 'clipboard'],
                    ['prompt' => 'Bagaimana alur catat & selesaikan produksi?', 'icon' => 'package'],
                ]
                : [
                    ['prompt' => 'Apa rute dan titik mangkal saya hari ini?', 'icon' => 'map'],
                    ['prompt' => 'Cara mulai mangkal dan input transaksi', 'icon' => 'receipt'],
                    ['prompt' => 'Cara request restock ke rider', 'icon' => 'truck'],
                    ['prompt' => 'Daftar harga menu kopi aktif', 'icon' => 'coffee'],
                ]));
@endphp

<style>
/* ===================== BREW.AI LOGO ANIMATIONS ===================== */
@keyframes brewaiFloat {
    0%, 100% { transform: translateY(0px); }
    50% { transform: translateY(-2px); }
}
@keyframes brewaiSteamRise {
    0% { opacity: 0.45; transform: translateY(1.5px) scale(0.95); }
    50% { opacity: 1; transform: translateY(-2px) scale(1.04); }
    100% { opacity: 0.45; transform: translateY(1.5px) scale(0.95); }
}
@keyframes brewaiSwirlPulse {
    0%, 100% { transform: scale(1); opacity: 1; }
    50% { transform: scale(1.02); opacity: 0.92; }
}
@keyframes brewaiThinkBounce {
    0%, 100% { transform: translateY(0) scale(1); }
    50% { transform: translateY(-3px) scale(1.06); }
}

.brewai-svg.brewai-animated {
    animation: brewaiFloat 3.6s cubic-bezier(0.45, 0.05, 0.55, 0.95) infinite;
    will-change: transform;
}
.brewai-svg.brewai-animated .brewai-swirl {
    transform-box: fill-box;
    transform-origin: center;
    animation: brewaiSwirlPulse 3.2s ease-in-out infinite;
}
.brewai-svg.brewai-animated .brewai-steam-1 {
    transform-box: fill-box;
    transform-origin: bottom center;
    animation: brewaiSteamRise 2.6s ease-in-out infinite;
}
.brewai-svg.brewai-animated .brewai-steam-2 {
    transform-box: fill-box;
    transform-origin: bottom center;
    animation: brewaiSteamRise 2.6s ease-in-out 0.7s infinite;
}

/* ===================== BREW.AI FLOATING LAUNCHER ===================== */
.bs-chat-fab {
    position: fixed;
    right: 24px;
    bottom: 24px;
    z-index: 950;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 7px 14px 7px 7px;
    border-radius: 0;
    border: 2px solid var(--ink);
    background: var(--yellow);
    color: var(--ink);
    font-family: 'IBM Plex Mono', monospace;
    font-weight: 700;
    font-size: .82rem;
    text-transform: uppercase;
    letter-spacing: .04em;
    box-shadow: 4px 4px 0 var(--ink);
    transition: transform .16s ease, box-shadow .16s ease;
}
.bs-chat-fab:hover {
    transform: translate(-2px, -2px);
    box-shadow: 6px 6px 0 var(--ink);
}
.bs-chat-fab-icon {
    width: 34px;
    height: 34px;
    border-radius: 0;
    background: #fff;
    border: 2px solid var(--ink);
    display: grid;
    place-items: center;
    flex-shrink: 0;
    transition: transform .2s ease;
}
.bs-chat-fab:hover .bs-chat-fab-icon {
    transform: scale(1.05);
}
.bs-chat-fab-dot {
    width: 8px;
    height: 8px;
    border-radius: 0;
    background: var(--red);
    border: 1.5px solid var(--ink);
}

/* ===================== BREW.AI PANEL (COMPACT + FULLSCREEN) ===================== */
.bs-chat-panel {
    position: fixed;
    right: 24px;
    bottom: 86px;
    z-index: 960;
    width: 416px;
    max-width: calc(100vw - 28px);
    height: 590px;
    max-height: calc(100vh - 110px);
    background: #fff;
    border: 2px solid var(--ink);
    border-radius: 0;
    box-shadow: 6px 6px 0 var(--ink);
    display: flex;
    flex-direction: row;
    overflow: hidden;
    opacity: 0;
    visibility: hidden;
    pointer-events: none;
    transform: translateY(14px) scale(0.97);
    transform-origin: bottom right;
    transition: opacity .22s ease, transform .22s ease, width .2s ease, height .2s ease, visibility 0s linear .22s;
}
.bs-chat-panel.open {
    opacity: 1;
    visibility: visible;
    pointer-events: auto;
    transform: translateY(0) scale(1);
    transition: opacity .22s ease, transform .22s ease, width .2s ease, height .2s ease, visibility 0s linear 0s;
}
.bs-chat-panel.expanded {
    inset: 0 !important;
    right: 0 !important;
    bottom: 0 !important;
    width: 100vw !important;
    height: 100vh !important;
    max-width: 100vw !important;
    max-height: 100vh !important;
    border-radius: 0 !important;
    border: none !important;
    box-shadow: none !important;
    z-index: 1250 !important;
    background: var(--paper);
}

/* ===================== FULLSCREEN LEFT SIDEBAR ===================== */
.bs-fs-sidebar {
    display: none;
    width: 274px;
    flex-shrink: 0;
    background: #fff;
    border-right: 2px solid var(--ink);
    flex-direction: column;
    overflow: hidden;
}
.bs-chat-panel.expanded:not(.fs-sidebar-collapsed) .bs-fs-sidebar {
    display: flex;
}
.bs-fs-brand {
    padding: 15px 16px;
    display: flex;
    align-items: center;
    gap: 10px;
    background: var(--yellow);
    border-bottom: 2px solid var(--ink);
}
.bs-fs-brand-badge {
    width: 38px;
    height: 38px;
    border-radius: 0;
    background: #fff;
    border: 2px solid var(--ink);
    display: grid;
    place-items: center;
    flex-shrink: 0;
}
.bs-fs-brand h4 {
    font-family: 'Anton', 'Space Grotesk', sans-serif;
    font-size: 1.15rem;
    font-weight: 400;
    letter-spacing: .03em;
    text-transform: uppercase;
    color: var(--ink);
    line-height: 1.05;
}
.bs-fs-brand span {
    font-family: 'IBM Plex Mono', monospace;
    font-size: .66rem;
    font-weight: 700;
    color: var(--ink);
}
.bs-fs-new-btn {
    margin: 12px 14px 10px;
    padding: 10px 14px;
    border-radius: 0;
    border: 2px solid var(--ink);
    background: var(--ink);
    color: var(--yellow);
    font-family: 'IBM Plex Mono', monospace;
    font-size: .78rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .04em;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    box-shadow: 3px 3px 0 var(--yellow);
    transition: transform .12s ease, box-shadow .12s ease;
}
.bs-fs-new-btn:hover {
    transform: translate(-1px, -1px);
    background: var(--red);
    color: #fff;
    box-shadow: 4px 4px 0 var(--ink);
}
.bs-fs-search-wrap {
    padding: 0 14px 10px;
    border-bottom: 2px solid var(--ink);
}
.bs-fs-search {
    position: relative;
}
.bs-fs-search-icon {
    position: absolute;
    left: 10px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--ink);
    display: grid;
    place-items: center;
}
.bs-fs-search input {
    width: 100%;
    padding: 8px 10px 8px 31px;
    border-radius: 0;
    border: 2px solid var(--ink);
    background: var(--paper);
    font-family: inherit;
    font-size: .78rem;
    color: var(--ink);
}
.bs-fs-search input:focus {
    outline: none;
    background: #fff;
    box-shadow: 2px 2px 0 var(--yellow);
}
.bs-fs-history-list {
    flex: 1;
    overflow-y: auto;
    padding: 10px 12px;
    display: flex;
    flex-direction: column;
    gap: 7px;
}
.bs-fs-foot {
    padding: 10px 14px;
    border-top: 2px solid var(--ink);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    font-family: 'IBM Plex Mono', monospace;
    font-size: .68rem;
    font-weight: 700;
    color: var(--gray-500);
    background: var(--paper);
}

/* ===================== MAIN CHAT COLUMN ===================== */
.bs-chat-main {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    position: relative;
    background: #fff;
}
.bs-chat-panel.expanded .bs-chat-main {
    background: var(--paper);
}

/* Compact Header */
.bs-chat-header {
    background: var(--ink);
    color: #fff;
    padding: 12px 14px;
    border-bottom: 2px solid var(--ink);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    flex-shrink: 0;
}
.bs-chat-panel.expanded .bs-chat-header,
.bs-chat-panel.expanded .bs-chat-model-bar,
.bs-chat-panel.expanded .bs-chat-prompts {
    display: none;
}

/* Fullscreen Topbar */
.bs-fs-topbar {
    display: none;
    height: 60px;
    background: #fff;
    border-bottom: 2px solid var(--ink);
    padding: 0 20px;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-shrink: 0;
}
.bs-chat-panel.expanded .bs-fs-topbar {
    display: flex;
}
.bs-fs-topbar-left,
.bs-fs-topbar-right {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
}
.bs-fs-toggle-btn {
    width: 36px;
    height: 36px;
    border-radius: 0;
    border: 2px solid var(--ink);
    background: #fff;
    color: var(--ink);
    display: grid;
    place-items: center;
    flex-shrink: 0;
    box-shadow: 2px 2px 0 var(--ink);
}
.bs-fs-toggle-btn:hover {
    background: var(--yellow);
}
.bs-fs-chat-title {
    font-family: 'Anton', 'Space Grotesk', sans-serif;
    font-size: 1.08rem;
    font-weight: 400;
    letter-spacing: .03em;
    text-transform: uppercase;
    color: var(--ink);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 240px;
}
.bs-fs-model-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border-radius: 0;
    border: 2px solid var(--ink);
    background: var(--paper);
    color: var(--red);
}
.bs-fs-model-pill select {
    border: none;
    background: transparent;
    padding: 2px 4px;
    font-size: .76rem;
    font-weight: 700;
    color: var(--ink);
    box-shadow: none !important;
}
.bs-fs-focus-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 12px;
    border-radius: 0;
    background: var(--yellow);
    border: 2px solid var(--ink);
    color: var(--ink);
    font-family: 'IBM Plex Mono', monospace;
    font-size: .72rem;
    font-weight: 700;
    text-transform: uppercase;
}
.bs-fs-pill-btn {
    padding: 6px 13px;
    border-radius: 0;
    font-family: 'IBM Plex Mono', monospace;
    font-size: .74rem;
    font-weight: 700;
    text-transform: uppercase;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    border: 2px solid var(--ink);
    background: #fff;
    color: var(--ink);
    box-shadow: 2px 2px 0 var(--ink);
    transition: all .12s;
}
.bs-fs-pill-btn:hover {
    background: var(--yellow);
    transform: translate(-1px, -1px);
    box-shadow: 3px 3px 0 var(--ink);
}
.bs-fs-pill-btn.dark {
    background: var(--ink);
    border-color: var(--ink);
    color: var(--yellow);
}
.bs-fs-pill-btn.dark:hover {
    background: var(--red);
    color: #fff;
}

.bs-chat-brand {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
}
.bs-chat-avatar {
    width: 38px;
    height: 38px;
    border-radius: 0;
    background: var(--yellow);
    border: 2px solid #fff;
    display: grid;
    place-items: center;
    flex-shrink: 0;
    transition: transform .25s ease;
}
.bs-chat-avatar.is-thinking .brewai-svg,
.bs-fs-brand-badge.is-thinking .brewai-svg,
.bs-hero-logo-box.is-thinking .brewai-svg {
    animation: brewaiThinkBounce .75s ease-in-out infinite;
}
.bs-chat-title {
    font-family: 'Anton', 'Space Grotesk', sans-serif;
    font-size: 1.05rem;
    font-weight: 400;
    letter-spacing: .04em;
    text-transform: uppercase;
    line-height: 1.1;
    display: flex;
    align-items: center;
    gap: 7px;
}
.bs-chat-role-pill {
    font-family: 'IBM Plex Mono', monospace;
    font-size: .6rem;
    font-weight: 700;
    text-transform: uppercase;
    padding: 2px 6px;
    border-radius: 0;
    background: var(--yellow);
    color: var(--ink);
    border: 1.5px solid #fff;
}
.bs-chat-sub {
    font-family: 'IBM Plex Mono', monospace;
    font-size: .66rem;
    color: rgba(255, 255, 255, 0.78);
    display: flex;
    align-items: center;
    gap: 5px;
    margin-top: 2px;
}
.bs-chat-actions {
    display: flex;
    align-items: center;
    gap: 5px;
}
.bs-chat-icon-btn {
    width: 30px;
    height: 30px;
    border-radius: 0;
    border: 1.5px solid rgba(255, 255, 255, 0.55);
    background: transparent;
    color: #fff;
    display: grid;
    place-items: center;
    transition: background .12s, color .12s;
}
.bs-chat-icon-btn:hover,
.bs-chat-icon-btn.active {
    background: var(--yellow);
    border-color: var(--yellow);
    color: var(--ink);
}

.bs-chat-model-bar {
    background: var(--paper);
    border-bottom: 2px solid var(--ink);
    padding: 8px 14px;
    display: flex;
    align-items: center;
    gap: 8px;
    flex-shrink: 0;
}
.bs-chat-model-label {
    font-family: 'IBM Plex Mono', monospace;
    font-size: .68rem;
    font-weight: 700;
    color: var(--ink);
    text-transform: uppercase;
    letter-spacing: .05em;
    white-space: nowrap;
}
.bs-chat-model-select {
    flex: 1;
    min-width: 0;
    padding: 6px 10px;
    border-radius: 0;
    border: 2px solid var(--ink);
    background: #fff;
    color: var(--ink);
    font-size: .76rem;
    font-weight: 700;
    font-family: inherit;
    cursor: pointer;
}
.bs-chat-model-select:focus {
    outline: none;
    box-shadow: 2px 2px 0 var(--yellow);
}

/* ===================== WORKSPACE & HERO WELCOME ===================== */
.bs-chat-workspace {
    position: relative;
    flex: 1;
    min-height: 0;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    background: var(--paper);
}

.bs-hero-welcome {
    display: none;
    flex: 1;
    overflow-y: auto;
    padding: 28px 24px;
    align-items: center;
    justify-content: center;
}
.bs-chat-panel.expanded.is-empty-chat .bs-hero-welcome {
    display: flex;
}
.bs-chat-panel.expanded.is-empty-chat .bs-chat-messages {
    display: none;
}
.bs-hero-inner {
    width: 100%;
    max-width: 680px;
    text-align: center;
    margin: auto;
}
.bs-hero-logo-box {
    width: 64px;
    height: 64px;
    border-radius: 0;
    background: var(--yellow);
    border: 2px solid var(--ink);
    display: inline-grid;
    place-items: center;
    margin-bottom: 16px;
    box-shadow: 4px 4px 0 var(--ink);
}
.bs-hero-inner h2 {
    font-family: 'Anton', 'Space Grotesk', sans-serif;
    font-size: 2.1rem;
    font-weight: 400;
    color: var(--ink);
    letter-spacing: .02em;
    text-transform: uppercase;
    margin-bottom: 8px;
}
.bs-hero-inner p {
    font-size: .88rem;
    color: var(--gray-500);
    max-width: 520px;
    margin: 0 auto;
    line-height: 1.6;
}
.bs-hero-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    margin-top: 24px;
    text-align: left;
}
.bs-hero-card {
    background: #fff;
    border: 2px solid var(--ink);
    border-radius: 0;
    padding: 14px 16px;
    display: flex;
    align-items: center;
    gap: 12px;
    cursor: pointer;
    box-shadow: 3px 3px 0 var(--ink);
    transition: background .12s, box-shadow .12s, transform .12s;
    text-align: left;
}
.bs-hero-card:hover {
    background: var(--yellow);
    box-shadow: 5px 5px 0 var(--ink);
    transform: translate(-2px, -2px);
}
.bs-hero-card-icon {
    width: 36px;
    height: 36px;
    border-radius: 0;
    border: 2px solid var(--ink);
    background: var(--paper);
    color: var(--ink);
    display: grid;
    place-items: center;
    flex-shrink: 0;
}
.bs-hero-card strong {
    display: block;
    font-size: .81rem;
    font-weight: 700;
    color: var(--ink);
    line-height: 1.3;
}
.bs-hero-card span {
    display: block;
    font-family: 'IBM Plex Mono', monospace;
    font-size: .68rem;
    color: var(--gray-500);
    margin-top: 2px;
}

.bs-chat-messages {
    flex: 1;
    overflow-y: auto;
    padding: 16px 14px;
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.bs-chat-panel.expanded .bs-chat-messages {
    padding: 24px max(24px, calc((100% - 800px) / 2));
}
.bs-msg-row {
    display: flex;
    flex-direction: column;
    max-width: 88%;
}
.bs-chat-panel.expanded .bs-msg-row {
    max-width: 78%;
}
.bs-msg-row.user {
    align-self: flex-end;
    align-items: flex-end;
}
.bs-msg-row.assistant {
    align-self: flex-start;
    align-items: flex-start;
}
.bs-msg-bubble {
    padding: 10px 13px;
    border-radius: 0;
    border: 2px solid var(--ink);
    font-size: .82rem;
    line-height: 1.55;
    word-wrap: break-word;
    box-shadow: 3px 3px 0 var(--ink);
}
.bs-msg-row.user .bs-msg-bubble {
    background: var(--yellow);
    color: var(--ink);
}
.bs-msg-row.assistant .bs-msg-bubble {
    background: #fff;
    color: var(--ink);
}
.bs-msg-bubble p { margin: 0 0 6px; }
.bs-msg-bubble p:last-child { margin-bottom: 0; }
.bs-msg-bubble ul, .bs-msg-bubble ol { margin: 4px 0 6px 18px; }
.bs-msg-bubble li { margin-bottom: 2px; }
.bs-msg-bubble code {
    background: var(--paper);
    color: var(--ink);
    border: 1px solid var(--ink);
    padding: 1px 5px;
    border-radius: 0;
    font-family: 'IBM Plex Mono', monospace;
    font-size: .74rem;
}
.bs-msg-row.user .bs-msg-bubble code {
    background: #fff;
    color: var(--ink);
}
.bs-msg-meta {
    font-family: 'IBM Plex Mono', monospace;
    font-size: .64rem;
    color: var(--gray-500);
    margin-top: 5px;
    padding: 0 2px;
}

/* ===================== COMPACT HISTORY DRAWER ===================== */
.bs-history-drawer {
    position: absolute;
    inset: 0;
    background: #fff;
    z-index: 20;
    display: flex;
    flex-direction: column;
    opacity: 0;
    visibility: hidden;
    transform: translateX(-14px);
    transition: opacity .2s ease, transform .22s ease, visibility 0s linear .22s;
}
.bs-history-drawer.open {
    opacity: 1;
    visibility: visible;
    transform: translateX(0);
    transition: opacity .2s ease, transform .22s ease, visibility 0s linear 0s;
}
.bs-chat-panel.expanded .bs-history-drawer {
    display: none !important;
}
.bs-history-head {
    padding: 12px 14px;
    border-bottom: 2px solid var(--ink);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    background: var(--yellow);
}
.bs-history-head h4 {
    font-size: .82rem;
    font-weight: 700;
    text-transform: uppercase;
    color: var(--ink);
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.bs-history-list {
    flex: 1;
    overflow-y: auto;
    padding: 10px 12px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.bs-history-item {
    border: 2px solid var(--ink);
    border-radius: 0;
    padding: 9px 11px;
    background: #fff;
    cursor: pointer;
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 8px;
    transition: background .12s, box-shadow .12s;
}
.bs-history-item:hover {
    background: #fffbeb;
    box-shadow: 2px 2px 0 var(--ink);
}
.bs-history-item.is-active {
    background: var(--yellow);
    box-shadow: 3px 3px 0 var(--ink);
}
.bs-history-title {
    font-size: .79rem;
    font-weight: 700;
    color: var(--ink);
    line-height: 1.35;
    margin-bottom: 3px;
}
.bs-history-meta {
    font-family: 'IBM Plex Mono', monospace;
    font-size: .66rem;
    color: var(--gray-500);
    display: flex;
    align-items: center;
    gap: 5px;
    flex-wrap: wrap;
}
.bs-history-del {
    width: 25px;
    height: 25px;
    border-radius: 0;
    border: 1.5px solid var(--ink);
    background: #fff;
    color: var(--ink);
    display: grid;
    place-items: center;
    flex-shrink: 0;
    transition: background .12s, color .12s;
}
.bs-history-del:hover {
    background: var(--red);
    color: #fff;
}

/* ===================== PROMPTS & INPUT AREA ===================== */
.bs-chat-prompts {
    padding: 8px 14px;
    background: #fff;
    border-top: 2px solid var(--ink);
    display: flex;
    gap: 6px;
    overflow-x: auto;
    scrollbar-width: none;
    flex-shrink: 0;
}
.bs-chat-prompts::-webkit-scrollbar { display: none; }
.bs-prompt-chip {
    flex-shrink: 0;
    padding: 5px 10px;
    border-radius: 0;
    border: 1.5px solid var(--ink);
    background: var(--paper);
    color: var(--ink);
    font-size: .71rem;
    font-weight: 700;
    transition: all .12s;
}
.bs-prompt-chip:hover {
    background: var(--yellow);
    box-shadow: 2px 2px 0 var(--ink);
}

.bs-chat-footer {
    background: #fff;
    border-top: 2px solid var(--ink);
    padding: 10px 12px 9px;
    flex-shrink: 0;
}
.bs-chat-panel.expanded .bs-chat-footer {
    background: transparent;
    border-top: none;
    padding: 8px max(24px, calc((100% - 760px) / 2)) 16px;
}
.bs-chat-form {
    display: flex;
    gap: 8px;
    align-items: flex-end;
}
.bs-chat-panel.expanded .bs-chat-form {
    background: #fff;
    border: 2px solid var(--ink);
    border-radius: 0;
    padding: 7px 9px 7px 10px;
    box-shadow: 4px 4px 0 var(--ink);
    align-items: center;
}
.bs-chat-panel.expanded .bs-chat-form:focus-within {
    box-shadow: 6px 6px 0 var(--yellow);
}
.bs-fs-input-plus {
    display: none;
    width: 34px;
    height: 34px;
    border-radius: 0;
    border: 2px solid var(--ink);
    background: var(--paper);
    color: var(--ink);
    place-items: center;
    flex-shrink: 0;
    transition: all .12s;
}
.bs-fs-input-plus:hover {
    background: var(--yellow);
}
.bs-chat-panel.expanded .bs-fs-input-plus {
    display: grid;
}

.bs-chat-input {
    flex: 1;
    resize: none;
    min-height: 40px;
    max-height: 100px;
    padding: 9px 12px;
    border: 2px solid var(--ink);
    border-radius: 0;
    font-family: inherit;
    font-size: .82rem;
    color: var(--ink);
    background: var(--paper);
    line-height: 1.4;
}
.bs-chat-input:focus {
    outline: none;
    background: #fff;
    box-shadow: 2px 2px 0 var(--yellow);
}
.bs-chat-panel.expanded .bs-chat-input {
    border: none;
    background: transparent;
    box-shadow: none !important;
    min-height: 24px;
    padding: 6px 8px;
    font-size: .86rem;
}
.bs-chat-send {
    width: 40px;
    height: 40px;
    border-radius: 0;
    border: 2px solid var(--ink);
    background: var(--ink);
    color: var(--yellow);
    display: grid;
    place-items: center;
    flex-shrink: 0;
    box-shadow: 2px 2px 0 var(--ink);
    transition: background .12s, transform .12s;
}
.bs-chat-panel.expanded .bs-chat-send {
    width: 36px;
    height: 36px;
    border-radius: 0;
    background: var(--yellow);
    color: var(--ink);
}
.bs-chat-panel.expanded .bs-chat-send:hover:not(:disabled) {
    background: var(--red);
    color: #fff;
}
.bs-chat-send:hover:not(:disabled) {
    background: var(--red);
    color: #fff;
    transform: translate(-1px, -1px);
}
.bs-chat-send:disabled {
    opacity: .55;
    cursor: not-allowed;
}
.bs-chat-footnote-row {
    margin-top: 7px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    font-family: 'IBM Plex Mono', monospace;
    font-size: .65rem;
    color: var(--gray-500);
    padding: 0 2px;
}

.bs-typing {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 2px 0;
}
.bs-typing span {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: var(--gray-400);
    animation: bsTypingBounce 1.1s infinite ease-in-out;
}
.bs-typing span:nth-child(2) { animation-delay: .15s; }
.bs-typing span:nth-child(3) { animation-delay: .3s; }
@keyframes bsTypingBounce {
    0%, 80%, 100% { transform: scale(0.75); opacity: .45; }
    40% { transform: scale(1.1); opacity: 1; }
}

@media (max-width: 760px) {
    .bs-chat-fab { right: 16px; bottom: 16px; padding: 7px 14px 7px 8px; }
    .bs-chat-panel {
        right: 12px;
        bottom: 72px;
        width: calc(100vw - 24px);
        height: calc(100vh - 96px);
    }
    .bs-chat-panel.expanded .bs-fs-sidebar {
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        z-index: 30;
        box-shadow: var(--shadow-lg);
    }
    .bs-hero-grid { grid-template-columns: 1fr; }
    .bs-fs-focus-pill { display: none; }
}
</style>

<!-- Floating Launcher -->
<button type="button" id="bsChatFab" class="bs-chat-fab" aria-label="Buka Brew.AI Assistant">
    <span class="bs-chat-fab-icon">
        <x-brewai-avatar :size="26" :animated="true" />
    </span>
    <span>Brew.AI</span>
    <span class="bs-chat-fab-dot"></span>
</button>

<!-- Chat Panel (Compact Drawer + Fullscreen Workspace) -->
<section id="bsChatPanel" class="bs-chat-panel is-empty-chat" aria-label="Brew.AI Chatbot" role="dialog">
    <!-- Left Sidebar (Visible in Fullscreen) -->
    <aside id="bsFsSidebar" class="bs-fs-sidebar" aria-label="Riwayat & Ruang Obrolan Brew.AI">
        <div class="bs-fs-brand">
            <div id="bsFsBrandBadge" class="bs-fs-brand-badge">
                <x-brewai-avatar :size="30" :animated="true" />
            </div>
            <div>
                <h4>Brew.AI</h4>
                <span>Riwayat &amp; Ruang Obrolan</span>
            </div>
        </div>
        <button type="button" id="bsFsNewChatBtn" class="bs-fs-new-btn">
            <x-icon name="plus" :size="15" /> Obrolan Baru
        </button>
        <div class="bs-fs-search-wrap">
            <div class="bs-fs-search">
                <span class="bs-fs-search-icon"><x-icon name="search" :size="13" /></span>
                <input type="text" id="bsFsHistorySearch" placeholder="Cari riwayat chat...">
            </div>
        </div>
        <div id="bsFsHistoryList" class="bs-fs-history-list"></div>
        <div class="bs-fs-foot">
            <span style="display:inline-flex;align-items:center;gap:6px">
                <span style="width:7px;height:7px;border-radius:50%;background:var(--success);display:inline-block"></span>
                Riwayat tersimpan lokal
            </span>
            <button type="button" id="bsFsClearAllBtn" class="btn btn-xs btn-ghost" style="color:var(--danger);padding:2px 6px">Hapus Semua</button>
        </div>
    </aside>

    <!-- Main Chat Column -->
    <div class="bs-chat-main">
        <!-- Compact Header -->
        <div class="bs-chat-header">
            <div class="bs-chat-brand">
                <div id="bsChatHeaderAvatar" class="bs-chat-avatar">
                    <x-brewai-avatar :size="30" :animated="true" />
                </div>
                <div>
                    <div class="bs-chat-title">
                        Brew.AI
                        <span class="bs-chat-role-pill">{{ $roleBadgeText }}</span>
                    </div>
                    <div class="bs-chat-sub">
                        <span style="width:6px;height:6px;border-radius:50%;background:#4ade80;display:inline-block"></span>
                        Asisten Cerdas BrewSpot
                    </div>
                </div>
            </div>
            <div class="bs-chat-actions">
                <button type="button" id="bsChatNewBtn" class="bs-chat-icon-btn" title="Obrolan baru" aria-label="Mulai obrolan baru">
                    <x-icon name="plus" :size="15" />
                </button>
                <button type="button" id="bsChatHistoryBtn" class="bs-chat-icon-btn" title="Riwayat chat" aria-label="Buka riwayat percakapan">
                    <x-icon name="clock" :size="15" />
                </button>
                <button type="button" id="bsChatExpandBtn" class="bs-chat-icon-btn" title="Perbesar satu layar" aria-label="Perbesar satu layar">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/>
                        <line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/>
                    </svg>
                </button>
                <button type="button" id="bsChatCloseBtn" class="bs-chat-icon-btn" title="Tutup" aria-label="Tutup chatbot">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Fullscreen Topbar -->
        <div class="bs-fs-topbar">
            <div class="bs-fs-topbar-left">
                <button type="button" id="bsFsSidebarToggle" class="bs-fs-toggle-btn" title="Tampilkan / Sembunyikan Riwayat" aria-label="Toggle sidebar riwayat">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
                    </svg>
                </button>
                <span id="bsFsChatTitle" class="bs-fs-chat-title">Obrolan Baru</span>
                <div id="bsFsModelSlot" class="bs-fs-model-pill">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>
                    </svg>
                </div>
            </div>
            <div class="bs-fs-topbar-right">
                <span class="bs-fs-focus-pill">
                    <span style="width:7px;height:7px;border-radius:50%;background:var(--blue);display:inline-block"></span>
                    Fokus BrewSpot
                </span>
                <button type="button" id="bsFsTopNewBtn" class="bs-fs-pill-btn dark">
                    <x-icon name="plus" :size="13" /> Baru
                </button>
                <button type="button" id="bsFsBackBtn" class="bs-fs-pill-btn">
                    ← Kembali
                </button>
            </div>
        </div>

        <!-- Compact Model Bar -->
        <div id="bsCompactModelSlot" class="bs-chat-model-bar">
            <label for="bsChatModelSelect" class="bs-chat-model-label">Model AI</label>
            <select id="bsChatModelSelect" class="bs-chat-model-select" title="Pilih model AI OpenRouter">
                @foreach($chatbotModels as $modelId => $meta)
                    <option value="{{ $modelId }}" {{ $modelId === $chatbotDefaultModel ? 'selected' : '' }}>
                        {{ $meta['name'] ?? $modelId }} ({{ $meta['badge'] ?? 'AI' }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="bs-chat-workspace">
            <!-- Fullscreen Empty Hero Welcome (matches reference layout) -->
            <div id="bsHeroWelcome" class="bs-hero-welcome">
                <div class="bs-hero-inner">
                    <div id="bsHeroLogoBox" class="bs-hero-logo-box">
                        <x-brewai-avatar :size="44" :animated="true" />
                    </div>
                    <h2>Halo, {{ $firstName }}! Aku Brew.AI</h2>
                    <p>
                        @if($isOwner)
                            Asisten AI cerdas di <strong>BrewSpot</strong>. Tanyakan ringkasan penjualan hari ini, stok bahan baku, produksi barista, rute driver, atau restock rider.
                        @elseif($isRider)
                            Asisten AI cerdas di <strong>BrewSpot</strong>. Tanyakan antrian restock driver, lokasi driver aktif di Wonosobo, atau panduan pengantaran stok.
                        @elseif($isBarista)
                            Asisten AI cerdas di <strong>BrewSpot</strong>. Tanyakan stok produk siap restock yang menipis, kebutuhan restock lapangan, atau panduan catat batch produksi.
                        @else
                            Asisten AI cerdas di <strong>BrewSpot</strong>. Tanyakan jadwal rute Anda hari ini, panduan mangkal, request restock ke rider, atau daftar menu aktif.
                        @endif
                    </p>
                    <div class="bs-hero-grid">
                        @foreach($quickCards as $card)
                        <button type="button" class="bs-hero-card bs-prompt-trigger" data-prompt="{{ $card['prompt'] }}">
                            <div class="bs-hero-card-icon">
                                <x-icon :name="$card['icon']" :size="18" />
                            </div>
                            <div>
                                <strong>{{ $card['prompt'] }}</strong>
                                <span>Klik untuk bertanya</span>
                            </div>
                        </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Messages Stream -->
            <div id="bsChatMessages" class="bs-chat-messages"></div>

            <!-- Compact Mode History Slide-Over Drawer -->
            <aside id="bsChatHistoryDrawer" class="bs-history-drawer" aria-label="Riwayat Percakapan Brew.AI">
                <div class="bs-history-head">
                    <h4><x-icon name="clock" :size="15" /> Riwayat Chat <span id="bsHistoryCountBadge" class="badge badge-blue">0</span></h4>
                    <div style="display:flex;align-items:center;gap:6px">
                        <button type="button" id="bsHistoryClearAllBtn" class="btn btn-xs btn-danger">Hapus Semua</button>
                        <button type="button" id="bsHistoryCloseBtn" class="btn btn-xs btn-outline">Tutup</button>
                    </div>
                </div>
                <div style="padding:10px 12px 0;display:flex;flex-direction:column;gap:8px">
                    <button type="button" id="bsHistoryNewChatBtn" class="btn btn-primary btn-sm" style="width:100%;justify-content:center">
                        <x-icon name="plus" :size="14" /> Mulai Obrolan Baru
                    </button>
                    <div class="bs-fs-search">
                        <span class="bs-fs-search-icon"><x-icon name="search" :size="13" /></span>
                        <input type="text" id="bsCompactHistorySearch" placeholder="Cari riwayat chat...">
                    </div>
                </div>
                <div id="bsHistoryList" class="bs-history-list"></div>
            </aside>
        </div>

        <!-- Compact Quick Prompts -->
        <div class="bs-chat-prompts" id="bsChatPrompts">
            @foreach($quickCards as $card)
                <button type="button" class="bs-prompt-chip bs-prompt-trigger" data-prompt="{{ $card['prompt'] }}">{{ $card['prompt'] }}</button>
            @endforeach
        </div>

        <!-- Input & Footer -->
        <div class="bs-chat-footer">
            <form id="bsChatForm" class="bs-chat-form">
                <button type="button" id="bsFsInputPlusBtn" class="bs-fs-input-plus" title="Obrolan baru" aria-label="Obrolan baru">
                    <x-icon name="plus" :size="15" />
                </button>
                <textarea
                    id="bsChatInput"
                    class="bs-chat-input"
                    rows="1"
                    placeholder="Tanya Brew.AI seputar BrewSpot, rute, menu, atau stok..."
                    maxlength="1500"
                ></textarea>
                <button type="submit" id="bsChatSendBtn" class="bs-chat-send" title="Kirim pesan" aria-label="Kirim pesan">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <line x1="22" y1="2" x2="11" y2="13"/>
                        <polygon points="22 2 15 22 11 13 2 9 22 2"/>
                    </svg>
                </button>
            </form>
            <div class="bs-chat-footnote-row">
                <span>Brew.AI fokus pada sistem BrewSpot • Pertanyaan OOT dibatasi</span>
                <span id="bsCharCount">0/1500</span>
            </div>
        </div>
    </div>
</section>

<script>
(function () {
    const endpoint = @json(route('chatbot.message'));
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const userId = @json($chatbotUser->id);
    const userName = @json($chatbotUser->name);
    const isOwner = @json($isOwner);
    const isRider = @json($isRider);
    const isBarista = @json($isBarista);

    const legacySessionKey = `brewspot_chat_history_v1_${userId}`;
    const sessionsKey = `brewai_chat_sessions_v1_${userId}`;
    const activeSessionStorageKey = `brewai_active_session_v1_${userId}`;
    const modelStorageKey = `brewspot_chat_model_v1_${userId}`;

    const fab = document.getElementById('bsChatFab');
    const topbarBtn = document.getElementById('topbarAiBtn');
    const panel = document.getElementById('bsChatPanel');
    const closeBtn = document.getElementById('bsChatCloseBtn');
    const expandBtn = document.getElementById('bsChatExpandBtn');
    const newBtn = document.getElementById('bsChatNewBtn');
    const historyBtn = document.getElementById('bsChatHistoryBtn');
    const historyDrawer = document.getElementById('bsChatHistoryDrawer');
    const historyList = document.getElementById('bsHistoryList');
    const fsHistoryList = document.getElementById('bsFsHistoryList');
    const historyCountBadge = document.getElementById('bsHistoryCountBadge');
    const historyCloseBtn = document.getElementById('bsHistoryCloseBtn');
    const historyNewChatBtn = document.getElementById('bsHistoryNewChatBtn');
    const historyClearAllBtn = document.getElementById('bsHistoryClearAllBtn');
    const fsClearAllBtn = document.getElementById('bsFsClearAllBtn');
    const fsNewChatBtn = document.getElementById('bsFsNewChatBtn');
    const fsTopNewBtn = document.getElementById('bsFsTopNewBtn');
    const fsInputPlusBtn = document.getElementById('bsFsInputPlusBtn');
    const fsBackBtn = document.getElementById('bsFsBackBtn');
    const fsSidebarToggle = document.getElementById('bsFsSidebarToggle');
    const fsChatTitle = document.getElementById('bsFsChatTitle');
    const fsHistorySearch = document.getElementById('bsFsHistorySearch');
    const compactHistorySearch = document.getElementById('bsCompactHistorySearch');
    const compactModelSlot = document.getElementById('bsCompactModelSlot');
    const fsModelSlot = document.getElementById('bsFsModelSlot');
    const modelSelect = document.getElementById('bsChatModelSelect');
    const headerAvatar = document.getElementById('bsChatHeaderAvatar');
    const fsBrandBadge = document.getElementById('bsFsBrandBadge');
    const heroLogoBox = document.getElementById('bsHeroLogoBox');
    const messagesBox = document.getElementById('bsChatMessages');
    const form = document.getElementById('bsChatForm');
    const input = document.getElementById('bsChatInput');
    const charCount = document.getElementById('bsCharCount');
    const sendBtn = document.getElementById('bsChatSendBtn');
    const promptTriggers = document.querySelectorAll('.bs-prompt-trigger');

    const ICON_EXPAND = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/></svg>';
    const ICON_COMPRESS = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="4 14 10 14 10 20"/><polyline points="20 10 14 10 14 4"/><line x1="14" y1="10" x2="21" y2="3"/><line x1="3" y1="21" x2="10" y2="14"/></svg>';

    let isSending = false;
    let searchQuery = '';
    let sessions = loadSessions();
    let activeSessionId = localStorage.getItem(activeSessionStorageKey) || null;
    let history = [];

    migrateLegacySession();

    if (activeSessionId) {
        const found = sessions.find(s => s.id === activeSessionId);
        if (found) {
            history = Array.isArray(found.messages) ? [...found.messages] : [];
        } else {
            activeSessionId = null;
        }
    }

    const savedModel = localStorage.getItem(modelStorageKey);
    if (savedModel && Array.from(modelSelect.options).some(o => o.value === savedModel)) {
        modelSelect.value = savedModel;
    }

    modelSelect.addEventListener('change', function () {
        localStorage.setItem(modelStorageKey, modelSelect.value);
    });

    function generateId() {
        return 'chat_' + Date.now() + '_' + Math.random().toString(36).slice(2, 7);
    }

    function welcomeText() {
        if (isOwner) {
            return `Halo **${userName}**! Aku **Brew.AI**, siap bantu memantau penjualan, stok bahan baku, produksi barista, rute driver, restock rider, dan panduan sistem BrewSpot.`;
        }
        if (isRider) {
            return `Halo **${userName}**! Aku **Brew.AI**, siap bantu cek antrian restock, tugas pengantaran aktif, lokasi driver di lapangan, dan panduan alur restock.`;
        }
        if (isBarista) {
            return `Halo **${userName}**! Aku **Brew.AI**, siap bantu memantau stok produk siap restock, kebutuhan restock lapangan, bahan baku, dan panduan batch produksi.`;
        }
        return `Halo **${userName}**! Aku **Brew.AI**, siap bantu cek rute hari ini, panduan mangkal, request restock ke rider, input transaksi, dan daftar menu BrewSpot.`;
    }

    function loadSessions() {
        try {
            const raw = localStorage.getItem(sessionsKey);
            const parsed = raw ? JSON.parse(raw) : [];
            return Array.isArray(parsed) ? parsed : [];
        } catch (e) {
            return [];
        }
    }

    function persistSessions() {
        try {
            localStorage.setItem(sessionsKey, JSON.stringify(sessions.slice(0, 30)));
            if (activeSessionId) {
                localStorage.setItem(activeSessionStorageKey, activeSessionId);
            } else {
                localStorage.removeItem(activeSessionStorageKey);
            }
        } catch (e) {}
    }

    function migrateLegacySession() {
        try {
            const legacyRaw = sessionStorage.getItem(legacySessionKey);
            if (!legacyRaw || sessions.length > 0) return;
            const legacyMsgs = JSON.parse(legacyRaw);
            if (Array.isArray(legacyMsgs) && legacyMsgs.length > 0) {
                const firstUser = legacyMsgs.find(m => m.role === 'user')?.content || 'Percakapan Sebelumnya';
                const id = generateId();
                sessions.unshift({
                    id,
                    title: firstUser.slice(0, 50),
                    modelLabel: 'Brew.AI',
                    updatedAt: Date.now(),
                    messages: legacyMsgs.slice(-30),
                });
                activeSessionId = id;
                persistSessions();
                sessionStorage.removeItem(legacySessionKey);
            }
        } catch (e) {}
    }

    function updateChatHeaderState() {
        const isEmpty = history.length === 0;
        panel.classList.toggle('is-empty-chat', isEmpty);
        if (fsChatTitle) {
            const active = activeSessionId ? sessions.find(s => s.id === activeSessionId) : null;
            fsChatTitle.textContent = active?.title || 'Obrolan Baru';
        }
    }

    function syncActiveSession(modelLabel = 'Brew.AI') {
        if (history.length === 0) return;
        const firstUser = history.find(m => m.role === 'user')?.content || 'Obrolan Brew.AI';
        const title = firstUser.length > 48 ? firstUser.slice(0, 48) + '...' : firstUser;

        if (!activeSessionId) {
            activeSessionId = generateId();
        }

        const existingIdx = sessions.findIndex(s => s.id === activeSessionId);
        const entry = {
            id: activeSessionId,
            title,
            modelLabel,
            updatedAt: Date.now(),
            messages: history.slice(-30),
        };

        if (existingIdx >= 0) {
            sessions.splice(existingIdx, 1);
        }
        sessions.unshift(entry);
        persistSessions();
        updateChatHeaderState();
        renderHistoryLists();
    }

    function startNewChat() {
        if (isSending) return;
        history = [];
        activeSessionId = null;
        persistSessions();
        renderMessages();
        renderHistoryLists();
        toggleHistoryDrawer(false);
        input.focus();
    }

    function loadChatSession(sessionId) {
        if (isSending) return;
        const session = sessions.find(s => s.id === sessionId);
        if (!session) return;
        activeSessionId = session.id;
        history = Array.isArray(session.messages) ? [...session.messages] : [];
        persistSessions();
        renderMessages();
        renderHistoryLists();
        toggleHistoryDrawer(false);
    }

    function deleteChatSession(sessionId) {
        sessions = sessions.filter(s => s.id !== sessionId);
        if (activeSessionId === sessionId) {
            activeSessionId = null;
            history = [];
            renderMessages();
        }
        persistSessions();
        renderHistoryLists();
    }

    function clearAllSessions() {
        sessions = [];
        activeSessionId = null;
        history = [];
        persistSessions();
        renderMessages();
        renderHistoryLists();
    }

    function formatTimeLabel(ts) {
        try {
            const d = new Date(ts);
            return d.toLocaleString('id-ID', {
                day: '2-digit',
                month: 'short',
                hour: '2-digit',
                minute: '2-digit',
            });
        } catch (e) {
            return '';
        }
    }

    function escapeHtml(text) {
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatMarkdownLite(rawText) {
        const escaped = escapeHtml(rawText);
        const lines = escaped.split(/\r?\n/);
        let html = '';
        let inUl = false;
        let inOl = false;

        const closeLists = () => {
            if (inUl) { html += '</ul>'; inUl = false; }
            if (inOl) { html += '</ol>'; inOl = false; }
        };

        const inlineFormat = (s) => s
            .replace(/`([^`]+)`/g, '<code>$1</code>')
            .replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
            .replace(/\*([^*]+)\*/g, '<em>$1</em>');

        for (const line of lines) {
            const trimmed = line.trim();
            const ulMatch = trimmed.match(/^[-*•]\s+(.+)$/);
            const olMatch = trimmed.match(/^\d+\.\s+(.+)$/);

            if (ulMatch) {
                if (inOl) { html += '</ol>'; inOl = false; }
                if (!inUl) { html += '<ul>'; inUl = true; }
                html += `<li>${inlineFormat(ulMatch[1])}</li>`;
            } else if (olMatch) {
                if (inUl) { html += '</ul>'; inUl = false; }
                if (!inOl) { html += '<ol>'; inOl = true; }
                html += `<li>${inlineFormat(olMatch[1])}</li>`;
            } else if (trimmed === '') {
                closeLists();
            } else {
                closeLists();
                html += `<p>${inlineFormat(trimmed)}</p>`;
            }
        }
        closeLists();
        return html || `<p>${inlineFormat(escaped)}</p>`;
    }

    function appendMessage(role, content, metaLabel = '') {
        const row = document.createElement('div');
        row.className = `bs-msg-row ${role}`;

        const bubble = document.createElement('div');
        bubble.className = 'bs-msg-bubble';
        bubble.innerHTML = formatMarkdownLite(content);
        row.appendChild(bubble);

        if (metaLabel) {
            const meta = document.createElement('div');
            meta.className = 'bs-msg-meta';
            meta.textContent = metaLabel;
            row.appendChild(meta);
        }

        messagesBox.appendChild(row);
        messagesBox.scrollTop = messagesBox.scrollHeight;
        return row;
    }

    function renderMessages() {
        messagesBox.innerHTML = '';
        appendMessage('assistant', welcomeText(), 'Brew.AI');
        for (const item of history) {
            appendMessage(item.role, item.content, item.meta || '');
        }
        updateChatHeaderState();
    }

    function populateHistoryContainer(container) {
        if (!container) return;
        const q = searchQuery.trim().toLowerCase();
        const filtered = q
            ? sessions.filter(s => (s.title || '').toLowerCase().includes(q))
            : sessions;

        container.innerHTML = '';

        if (filtered.length === 0) {
            container.innerHTML = `
                <div class="empty-state" style="padding:36px 14px">
                    <div class="ei">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    </div>
                    <p style="font-size:.78rem;line-height:1.5">
                        ${q ? 'Tidak ada riwayat yang cocok.' : '<strong>Belum ada riwayat chat</strong><br>Mulai obrolan baru agar percakapan tersimpan otomatis.'}
                    </p>
                </div>
            `;
            return;
        }

        filtered.forEach(session => {
            const item = document.createElement('div');
            item.className = 'bs-history-item' + (session.id === activeSessionId ? ' is-active' : '');
            const msgCount = Array.isArray(session.messages) ? session.messages.length : 0;

            item.innerHTML = `
                <div style="min-width:0;flex:1">
                    <div class="bs-history-title">${escapeHtml(session.title || 'Obrolan Brew.AI')}</div>
                    <div class="bs-history-meta">
                        <span>${escapeHtml(formatTimeLabel(session.updatedAt))}</span>
                        <span>•</span>
                        <span>${msgCount} pesan</span>
                    </div>
                </div>
                <button type="button" class="bs-history-del" title="Hapus percakapan" aria-label="Hapus percakapan">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                </button>
            `;

            item.addEventListener('click', () => loadChatSession(session.id));
            const delBtn = item.querySelector('.bs-history-del');
            if (delBtn) {
                delBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    deleteChatSession(session.id);
                });
            }
            container.appendChild(item);
        });
    }

    function renderHistoryLists() {
        if (historyCountBadge) {
            historyCountBadge.textContent = String(sessions.length);
        }
        const hasSessions = sessions.length > 0;
        if (historyClearAllBtn) historyClearAllBtn.style.display = hasSessions ? '' : 'none';
        if (fsClearAllBtn) fsClearAllBtn.style.display = hasSessions ? '' : 'none';

        populateHistoryContainer(historyList);
        populateHistoryContainer(fsHistoryList);
    }

    function toggleHistoryDrawer(forceOpen) {
        const shouldOpen = typeof forceOpen === 'boolean' ? forceOpen : !historyDrawer.classList.contains('open');
        historyDrawer.classList.toggle('open', shouldOpen);
        historyBtn.classList.toggle('active', shouldOpen);
        if (shouldOpen) {
            renderHistoryLists();
        }
    }

    function toggleFullscreen(forceExpand) {
        const shouldExpand = typeof forceExpand === 'boolean' ? forceExpand : !panel.classList.contains('expanded');
        panel.classList.toggle('expanded', shouldExpand);
        expandBtn.classList.toggle('active', shouldExpand);
        expandBtn.innerHTML = shouldExpand ? ICON_COMPRESS : ICON_EXPAND;
        expandBtn.title = shouldExpand ? 'Kembalikan ukuran normal' : 'Perbesar satu layar';
        expandBtn.setAttribute('aria-label', shouldExpand ? 'Kembalikan ukuran normal' : 'Perbesar satu layar');

        if (shouldExpand) {
            toggleHistoryDrawer(false);
            if (fsModelSlot && modelSelect) {
                fsModelSlot.appendChild(modelSelect);
            }
        } else {
            if (compactModelSlot && modelSelect) {
                compactModelSlot.appendChild(modelSelect);
            }
        }
        updateChatHeaderState();
        setTimeout(() => {
            messagesBox.scrollTop = messagesBox.scrollHeight;
            input.focus();
        }, 120);
    }

    function showTyping() {
        [headerAvatar, fsBrandBadge, heroLogoBox].forEach(el => el && el.classList.add('is-thinking'));
        const row = document.createElement('div');
        row.className = 'bs-msg-row assistant';
        row.id = 'bsTypingRow';
        row.innerHTML = `
            <div class="bs-msg-bubble">
                <div class="bs-typing"><span></span><span></span><span></span></div>
            </div>
            <div class="bs-msg-meta">Brew.AI sedang berpikir...</div>
        `;
        messagesBox.appendChild(row);
        messagesBox.scrollTop = messagesBox.scrollHeight;
    }

    function hideTyping() {
        [headerAvatar, fsBrandBadge, heroLogoBox].forEach(el => el && el.classList.remove('is-thinking'));
        const el = document.getElementById('bsTypingRow');
        if (el) el.remove();
    }

    function togglePanel(forceOpen) {
        const shouldOpen = typeof forceOpen === 'boolean' ? forceOpen : !panel.classList.contains('open');
        panel.classList.toggle('open', shouldOpen);
        if (!shouldOpen) {
            toggleHistoryDrawer(false);
        } else {
            setTimeout(() => input.focus(), 100);
        }
    }

    fab.addEventListener('click', () => togglePanel());
    if (topbarBtn) topbarBtn.addEventListener('click', () => togglePanel());
    closeBtn.addEventListener('click', () => {
        if (panel.classList.contains('expanded')) toggleFullscreen(false);
        togglePanel(false);
    });
    expandBtn.addEventListener('click', () => toggleFullscreen());
    fsBackBtn.addEventListener('click', () => toggleFullscreen(false));
    fsSidebarToggle.addEventListener('click', () => panel.classList.toggle('fs-sidebar-collapsed'));

    [newBtn, historyNewChatBtn, fsNewChatBtn, fsTopNewBtn, fsInputPlusBtn].forEach(btn => {
        if (btn) btn.addEventListener('click', startNewChat);
    });

    historyBtn.addEventListener('click', () => toggleHistoryDrawer());
    historyCloseBtn.addEventListener('click', () => toggleHistoryDrawer(false));
    historyClearAllBtn.addEventListener('click', clearAllSessions);
    fsClearAllBtn.addEventListener('click', clearAllSessions);

    [fsHistorySearch, compactHistorySearch].forEach(inp => {
        if (!inp) return;
        inp.addEventListener('input', function () {
            searchQuery = this.value;
            if (fsHistorySearch && fsHistorySearch !== this) fsHistorySearch.value = searchQuery;
            if (compactHistorySearch && compactHistorySearch !== this) compactHistorySearch.value = searchQuery;
            renderHistoryLists();
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && panel.classList.contains('open')) {
            if (historyDrawer.classList.contains('open')) {
                toggleHistoryDrawer(false);
            } else if (panel.classList.contains('expanded')) {
                toggleFullscreen(false);
            }
        }
    });

    promptTriggers.forEach(btn => {
        btn.addEventListener('click', () => {
            if (isSending) return;
            toggleHistoryDrawer(false);
            input.value = btn.getAttribute('data-prompt') || '';
            updateCharCount();
            sendMessage();
        });
    });

    function updateCharCount() {
        if (charCount) charCount.textContent = `${input.value.length}/1500`;
    }

    input.addEventListener('input', () => {
        input.style.height = 'auto';
        input.style.height = Math.min(input.scrollHeight, 100) + 'px';
        updateCharCount();
    });

    input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    });

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        sendMessage();
    });

    async function sendMessage() {
        const text = input.value.trim();
        if (!text || isSending) return;

        toggleHistoryDrawer(false);
        isSending = true;
        sendBtn.disabled = true;
        input.value = '';
        input.style.height = 'auto';
        updateCharCount();

        const recentHistory = history.slice(-10).map(m => ({ role: m.role, content: m.content }));
        const selectedModel = modelSelect.value;
        const selectedOptionLabel = modelSelect.options[modelSelect.selectedIndex]?.textContent || selectedModel;

        history.push({ role: 'user', content: text, meta: 'Anda' });
        syncActiveSession(selectedOptionLabel);
        appendMessage('user', text, 'Anda');
        showTyping();

        try {
            const res = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    message: text,
                    model: selectedModel,
                    history: recentHistory,
                }),
            });

            const data = await res.json().catch(() => ({}));
            hideTyping();

            if (!res.ok || !data.success) {
                const errMsg = data.message || 'Maaf, terjadi gangguan saat menghubungi AI. Coba pilih model lain.';
                appendMessage('assistant', `**Peringatan:** ${errMsg}`, 'Info Sistem');
            } else {
                const label = data.model_label || selectedModel;
                history.push({ role: 'assistant', content: data.reply, meta: label });
                syncActiveSession(label);
                appendMessage('assistant', data.reply, label);
            }
        } catch (err) {
            hideTyping();
            appendMessage('assistant', '**Koneksi Gagal:** Pastikan server Laravel & internet berjalan normal.', 'Info Sistem');
        } finally {
            isSending = false;
            sendBtn.disabled = false;
            input.focus();
        }
    }

    renderMessages();
    renderHistoryLists();
    updateCharCount();
})();
</script>
