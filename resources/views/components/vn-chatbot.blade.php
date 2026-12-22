@php
    $vnSpriteDir = public_path('images/barista');
    $vnSpriteExt = file_exists($vnSpriteDir.'/normal.png') ? 'png' : 'svg';
    $vnSpriteBase = asset('images/barista');
    $vnTable = session('order.table');
@endphp

<div class="vn-chat"
     data-vn-chat
     data-sprite-base="{{ $vnSpriteBase }}/"
     data-sprite-ext="{{ $vnSpriteExt }}"
     data-fallback-ext="svg"
     data-send-url="{{ route('chatbot.send') }}"
     data-table="{{ $vnTable }}">

    {{-- Tombol melayang: Mina, barista virtual --}}
    <button type="button"
            class="vn-fab"
            id="vnFab"
            aria-haspopup="dialog"
            aria-expanded="false"
            aria-controls="vnPanel"
            title="Tanya Mina, barista virtual">
        <span class="vn-fab-avatar" aria-hidden="true">
            <img src="{{ $vnSpriteBase }}/normal.{{ $vnSpriteExt }}"
                 data-vn-fab-img
                 data-normal="{{ $vnSpriteBase }}/normal.{{ $vnSpriteExt }}"
                 data-fallback="{{ $vnSpriteBase }}/normal.svg"
                 alt=""
                 onerror="this.onerror=null;this.src='{{ $vnSpriteBase }}/normal.svg';">
        </span>
        <span class="vn-fab-copy">
            <b>Mina</b>
            <small>Tanya menu? ✨</small>
        </span>
        <span class="vn-fab-ping" aria-hidden="true">AI</span>
    </button>

    {{-- Jendela visual novel --}}
    <section class="vn-panel"
             id="vnPanel"
             role="dialog"
             aria-modal="false"
             aria-labelledby="vnName"
             aria-describedby="vnText"
             hidden>
        <header class="vn-top">
            <div class="vn-brandline">
                <span class="vn-avatar-mini" aria-hidden="true">
                    <img src="{{ $vnSpriteBase }}/happy.{{ $vnSpriteExt }}"
                         alt=""
                         onerror="this.onerror=null;this.src='{{ $vnSpriteBase }}/happy.svg';">
                </span>
                <span class="vn-brandcopy">
                    <b>Mina <span class="vn-ai-badge">AI</span></b>
                    <small><span class="vn-online-dot" aria-hidden="true"></span> Barista Virtual · {{ config('kasirku.store.name') }}</small>
                </span>
            </div>
            <button type="button" class="vn-close" data-vn-close aria-label="Tutup chat Mina">
                <x-icon name="x" :size="18" />
            </button>
        </header>

        <div class="vn-stage">
            <span class="vn-stage-glow" aria-hidden="true"></span>
            <span class="vn-sparkle vn-sparkle-a" aria-hidden="true">✦</span>
            <span class="vn-sparkle vn-sparkle-b" aria-hidden="true">✧</span>

            <div class="vn-sprite" id="vnSpriteWrap" aria-hidden="true">
                <img src="{{ $vnSpriteBase }}/normal.{{ $vnSpriteExt }}"
                     id="vnSprite"
                     data-normal="{{ $vnSpriteBase }}/normal.{{ $vnSpriteExt }}"
                     data-happy="{{ $vnSpriteBase }}/happy.{{ $vnSpriteExt }}"
                     data-thinking="{{ $vnSpriteBase }}/thinking.{{ $vnSpriteExt }}"
                     data-fallback-normal="{{ $vnSpriteBase }}/normal.svg"
                     data-fallback-happy="{{ $vnSpriteBase }}/happy.svg"
                     data-fallback-thinking="{{ $vnSpriteBase }}/thinking.svg"
                     alt=""
                     draggable="false"
                     onerror="this.onerror=null;this.src='{{ $vnSpriteBase }}/normal.svg';">
                <span class="vn-sprite-ground" aria-hidden="true"></span>
            </div>

            <div class="vn-dialog" id="vnDialog" tabindex="0" title="Klik untuk mempercepat teks">
                <div class="vn-nameplate" id="vnName">
                    <b>Mina</b>
                    <span>Barista Virtual</span>
                </div>
                <p class="vn-text" id="vnText" aria-live="polite">Hai! Aku Mina, barista virtual {{ config('kasirku.store.name') }}. ☕ Mau aku bantu pilih menu yang paling cocok buat kamu?</p>
                <span class="vn-typing" id="vnTyping" hidden aria-hidden="true"><i></i><i></i><i></i></span>
                <span class="vn-skip" aria-hidden="true">klik untuk percepat</span>
            </div>
        </div>

        <div class="vn-recs" id="vnRecs" aria-live="polite" hidden></div>
        <div class="vn-thread" id="vnThread" hidden aria-label="Riwayat percakapan"></div>

        <div class="vn-bottom">
            <div class="vn-quick" id="vnQuick" aria-label="Pilihan cepat">
                <button type="button" data-vn-quick="Rekomendasi kopi best seller">☕ Rekomendasi kopi best seller</button>
                <button type="button" data-vn-quick="Menu yang nggak pahit">🍫 Menu yang nggak pahit</button>
                <button type="button" data-vn-quick="Camilan pendamping kopi">🥐 Camilan pendamping kopi</button>
                <button type="button" data-vn-quick="Menu yang masih ready stok">✅ Menu yang masih ready stok</button>
            </div>

            <form class="vn-form" id="vnForm" autocomplete="off">
                <label class="sr-only" for="vnInput">Tulis pesan untuk Mina</label>
                <input id="vnInput"
                       class="vn-input"
                       type="text"
                       name="message"
                       maxlength="500"
                       placeholder="Tanya Mina, mis. yang manis & creamy…"
                       enterkeyhint="send">
                <button type="submit" class="vn-send" id="vnSend" aria-label="Kirim pesan">
                    <x-icon name="send" :size="17" />
                </button>
            </form>

            <p class="vn-hint">Mina bisa keliru — cek menu &amp; harga final di keranjang, ya.</p>
        </div>
    </section>
</div>
