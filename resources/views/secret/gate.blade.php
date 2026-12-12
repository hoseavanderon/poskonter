<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0a0a0a">
    <title>Rahasia</title>
    <link rel="stylesheet" href="{{ asset('css/sf-pro.css') }}">
    <link rel="stylesheet" href="{{ asset('css/secret-gate.css') }}">
</head>
<body class="gate {{ $unlocked ? 'is-open' : 'is-locked' }}" data-unlocked="{{ $unlocked ? '1' : '0' }}">
    <div class="stage" aria-hidden="true">
        <span class="glow" id="glow"></span>
        <span class="grid"></span>
        <span class="ring ring-a"></span>
        <span class="ring ring-b"></span>
        <span class="ring ring-c"></span>
    </div>

    <main class="shell">
        <section class="lock" id="lockScreen" @if($unlocked) hidden @endif>
            <p class="kicker">Akses pribadi</p>
            <h1>Masukkan PIN</h1>
            <p class="hint">Empat angka. Setelah benar, pintu terbuka.</p>

            <div class="dots" id="pinDots" aria-live="polite" aria-label="PIN">
                <span></span><span></span><span></span><span></span>
            </div>
            <p class="status" id="pinStatus">Tekan tombol PIN di bawah</p>

            <div class="pad" id="pinPad" role="group" aria-label="Tombol PIN">
                <button type="button" data-digit="1">1</button>
                <button type="button" data-digit="2">2</button>
                <button type="button" data-digit="3">3</button>
                <button type="button" data-digit="4">4</button>
                <button type="button" data-digit="5">5</button>
                <button type="button" data-digit="6">6</button>
                <button type="button" data-digit="7">7</button>
                <button type="button" data-digit="8">8</button>
                <button type="button" data-digit="9">9</button>
                <button type="button" class="ghost" data-action="clear">C</button>
                <button type="button" data-digit="0">0</button>
                <button type="button" class="ghost" data-action="back" aria-label="Hapus">⌫</button>
            </div>
        </section>

        <section class="welcome" id="welcomeScreen" hidden>
            <span class="welcome-line"></span>
            <h2>
                <span>S</span><span>e</span><span>l</span><span>a</span><span>m</span><span>a</span><span>t</span>
                <span class="gap"></span>
                <span>d</span><span>a</span><span>t</span><span>a</span><span>n</span><span>g</span>
            </h2>
            <p>Anda diizinkan masuk.</p>
        </section>

        <section class="room" id="roomScreen" @if(! $unlocked) hidden @endif>
            <header class="room-top">
                <div>
                    <p class="kicker">Ruang pribadi</p>
                    <h1 id="helloText">Selamat datang</h1>
                </div>
                <div class="room-actions">
                    <button type="button" class="chip" id="invertBtn">Balik warna</button>
                    <button type="button" class="chip" id="lockBtn">Kunci</button>
                </div>
            </header>

            <div class="clock-card" id="clockCard">
                <p class="clock-label">Sekarang</p>
                <p class="clock-time" id="clockTime">00:00:00</p>
                <p class="clock-date" id="clockDate">—</p>
            </div>

            <div class="tiles">
                <button type="button" class="tile" data-panel="notes">
                    <span>01</span>
                    <strong>Catatan</strong>
                    <em>Tulis, simpan, buka lagi.</em>
                </button>
                <button type="button" class="tile" data-panel="pulse">
                    <span>02</span>
                    <strong>Denyut</strong>
                    <em>Sentuh untuk mengubah irama.</em>
                </button>
                <button type="button" class="tile" data-panel="focus">
                    <span>03</span>
                    <strong>Fokus</strong>
                    <em>Hitung mundur singkat.</em>
                </button>
            </div>

            <div class="panel" id="panelNotes" hidden>
                <div class="panel-head">
                    <h2>Catatan</h2>
                    <button type="button" class="chip" data-close>Tutup</button>
                </div>
                <textarea id="notesField" maxlength="1200" placeholder="Tulis sesuatu di sini..."></textarea>
                <p class="panel-foot" id="notesMeta">Tersimpan di perangkat ini</p>
            </div>

            <div class="panel" id="panelPulse" hidden>
                <div class="panel-head">
                    <h2>Denyut</h2>
                    <button type="button" class="chip" data-close>Tutup</button>
                </div>
                <button type="button" class="pulse" id="pulseOrb" aria-label="Ubah irama denyut"></button>
                <p class="panel-foot" id="pulseMeta">Ketuk lingkaran untuk mempercepat</p>
            </div>

            <div class="panel" id="panelFocus" hidden>
                <div class="panel-head">
                    <h2>Fokus</h2>
                    <button type="button" class="chip" data-close>Tutup</button>
                </div>
                <p class="focus-time" id="focusTime">01:00</p>
                <div class="focus-actions">
                    <button type="button" class="chip" id="focusStart">Mulai</button>
                    <button type="button" class="chip" id="focusReset">Ulang</button>
                </div>
            </div>
        </section>
    </main>

    <script>
        window.SECRET_GATE = {
            unlocked: {{ $unlocked ? 'true' : 'false' }},
            unlockUrl: @json(route('secret.unlock')),
            lockUrl: @json(route('secret.lock')),
            pin: '8421',
        };
    </script>
    <script src="{{ asset('js/secret-gate.js') }}"></script>
</body>
</html>
