<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#000000">
    <title>Rahasia</title>
    <link rel="stylesheet" href="{{ asset('css/sf-pro.css') }}">
    <link rel="stylesheet" href="{{ asset('css/secret-gate.css') }}?v=16">
</head>
<body class="gate {{ $unlocked ? 'is-open' : 'is-locked' }}" data-unlocked="{{ $unlocked ? '1' : '0' }}">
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
                <button type="button" class="ghost" data-action="back" aria-label="Hapus">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M8.2 6.5h10.3A1.5 1.5 0 0 1 20 8v8a1.5 1.5 0 0 1-1.5 1.5H8.2L3.8 12l4.4-5.5z"/>
                        <path d="M11.2 9.8l4.2 4.2M15.4 9.8l-4.2 4.2"/>
                    </svg>
                </button>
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
                <h1>TARGET 6 BULAN GA MAIN BIAR ......</h1>
                <button type="button" class="chip" id="lockBtn">Kunci</button>
            </header>

            <div class="clock-card">
                <div>
                    <p class="clock-label">Sekarang</p>
                    <p class="clock-time" id="clockTime">00:00:00</p>
                </div>
                <p class="clock-date" id="clockDate">—</p>
            </div>

            <div class="view-switch" role="tablist">
                <button type="button" class="chip is-active" id="showCalendar" role="tab" aria-selected="true">Kalender</button>
                <button type="button" class="chip" id="showReport" role="tab" aria-selected="false">Laporan</button>
            </div>

            <div class="pane" id="calendarView">
                <p class="legend">
                    <span class="swatch swatch-main"><svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 7l10 10M17 7L7 17"/></svg>Main</span>
                    <span class="swatch swatch-off"><svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M5.5 12.5l4.2 4.2L18.5 7.5"/></svg>Tidak main</span>
                </p>

                <div class="year-grid" id="yearGrid"></div>
                <div class="chooser" id="dayChooser">
                    <button type="button" class="opt opt-main" data-status="main" aria-label="Main"><svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 7l10 10M17 7L7 17"/></svg></button>
                    <button type="button" class="opt opt-off" data-status="off" aria-label="Tidak main"><svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M5.5 12.5l4.2 4.2L18.5 7.5"/></svg></button>
                </div>
            </div>

            <div class="pane" id="reportView" hidden>
                <article class="report-card streak-card">
                    <div class="streak-head">
                        <div>
                            <p class="kicker">Streak tidak main</p>
                            <h2 class="streak-number"><span id="streakCount">0</span><small>hari</small></h2>
                        </div>
                        <div class="ring" id="streakRing" aria-hidden="true"></div>
                    </div>
                    <p class="hint" id="streakLeft">183 hari lagi menuju 6 bulan tidak main.</p>
                    <div class="streak-track" aria-hidden="true"><span id="streakFill"></span></div>
                    <div class="chart" id="streakChart"></div>
                    <p class="chart-caption" id="chartCaption">Belum ada hari tercatat.</p>
                </article>
                <article class="report-card summary-card">
                    <section class="summary-row">
                        <div>
                            <p class="kicker">Bulan ini</p>
                            <h2 id="reportMonth">—</h2>
                        </div>
                        <div class="summary-metrics">
                            <div class="metric metric-main"><strong id="monthMain">0</strong><span>Main</span></div>
                            <div class="metric metric-off"><strong id="monthOff">0</strong><span>Tidak main</span></div>
                        </div>
                    </section>
                    <section class="summary-row">
                        <div>
                            <p class="kicker">Tahun ini</p>
                            <h2 id="reportYear">—</h2>
                        </div>
                        <div class="summary-metrics">
                            <div class="metric metric-main"><strong id="yearMain">0</strong><span>Main</span></div>
                            <div class="metric metric-off"><strong id="yearOff">0</strong><span>Tidak main</span></div>
                        </div>
                    </section>
                </article>
            </div>
        </section>
    </main>

    <script>
        window.SECRET_GATE = {
            unlocked: {{ $unlocked ? 'true' : 'false' }},
            unlockUrl: @json(route('secret.unlock')),
            lockUrl: @json(route('secret.lock')),
            pin: '8421',
            saveUrl: @json(route('secret.save')),
            marks: @json($marks),
        };
    </script>
    <script src="{{ asset('js/secret-gate.js') }}?v=15"></script>
</body>
</html>
