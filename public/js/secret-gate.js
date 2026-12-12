(function () {
    var config = window.SECRET_GATE || {};
    var body = document.body;
    var lockScreen = document.getElementById('lockScreen');
    var welcomeScreen = document.getElementById('welcomeScreen');
    var roomScreen = document.getElementById('roomScreen');
    var pinPad = document.getElementById('pinPad');
    var pinDots = document.getElementById('pinDots');
    var pinStatus = document.getElementById('pinStatus');
    var glow = document.getElementById('glow');
    var clockTime = document.getElementById('clockTime');
    var clockDate = document.getElementById('clockDate');
    var helloText = document.getElementById('helloText');
    var notesField = document.getElementById('notesField');
    var notesMeta = document.getElementById('notesMeta');
    var pulseOrb = document.getElementById('pulseOrb');
    var pulseMeta = document.getElementById('pulseMeta');
    var focusTime = document.getElementById('focusTime');
    var invertBtn = document.getElementById('invertBtn');
    var lockBtn = document.getElementById('lockBtn');
    var csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    var pin = '';
    var busy = false;
    var pulseMode = 0;
    var focusLeft = 60;
    var focusTimer = null;
    var notesKey = 'secret-gate-notes';

    function pad(value) {
        return String(value).padStart(2, '0');
    }

    function renderDots() {
        var dots = pinDots.querySelectorAll('span');
        dots.forEach(function (dot, index) {
            dot.classList.toggle('is-on', index < pin.length);
        });
    }

    function setStatus(text) {
        pinStatus.textContent = text;
    }

    function post(url, payload) {
        return fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(payload || {})
        });
    }

    function showRoom() {
        welcomeScreen.hidden = true;
        roomScreen.hidden = false;
        lockScreen.hidden = true;
        body.classList.remove('is-locked');
        body.classList.add('is-open');
        startClock();
        restoreNotes();
        greet();
    }

    function playWelcome() {
        lockScreen.hidden = true;
        roomScreen.hidden = true;
        welcomeScreen.hidden = false;
        welcomeScreen.classList.remove('is-play');
        void welcomeScreen.offsetWidth;
        welcomeScreen.classList.add('is-play');
        window.setTimeout(showRoom, 2100);
    }

    function failPin() {
        lockScreen.classList.remove('is-ok');
        lockScreen.classList.add('is-wrong');
        setStatus('PIN salah. Coba lagi.');
        window.setTimeout(function () {
            pin = '';
            renderDots();
            lockScreen.classList.remove('is-wrong');
            setStatus('Tekan tombol PIN di bawah');
            busy = false;
        }, 520);
    }

    function submitPin() {
        if (busy || pin.length !== 4) return;
        busy = true;

        if (pin !== String(config.pin || '')) {
            failPin();
            return;
        }

        lockScreen.classList.add('is-ok');
        setStatus('PIN benar');
        playWelcome();
        post(config.unlockUrl, { pin: pin }).catch(function () {});
    }

    function addDigit(digit) {
        if (busy || pin.length >= 4) return;
        pin += digit;
        renderDots();
        setStatus(pin.length < 4 ? 'Lanjut isi PIN' : 'PIN lengkap');
        if (pin.length === 4) submitPin();
    }

    function backspace() {
        if (busy) return;
        pin = pin.slice(0, -1);
        renderDots();
        setStatus('Tekan tombol PIN di bawah');
    }

    function clearPin() {
        if (busy) return;
        pin = '';
        renderDots();
        setStatus('Tekan tombol PIN di bawah');
    }

    function greet() {
        var hour = new Date().getHours();
        var text = 'Selamat datang';
        if (hour < 11) text = 'Selamat pagi';
        else if (hour < 15) text = 'Selamat siang';
        else if (hour < 18) text = 'Selamat sore';
        else text = 'Selamat malam';
        helloText.textContent = text;
    }

    function tickClock() {
        var now = new Date();
        clockTime.textContent = pad(now.getHours()) + ':' + pad(now.getMinutes()) + ':' + pad(now.getSeconds());
        clockDate.textContent = now.toLocaleDateString('id-ID', {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year: 'numeric'
        });
    }

    function startClock() {
        tickClock();
        window.setInterval(tickClock, 1000);
    }

    function restoreNotes() {
        try {
            notesField.value = localStorage.getItem(notesKey) || '';
        } catch (e) {}
    }

    function saveNotes() {
        try {
            localStorage.setItem(notesKey, notesField.value);
            notesMeta.textContent = 'Tersimpan di perangkat ini';
        } catch (e) {
            notesMeta.textContent = 'Catatan hanya tersimpan di sesi ini';
        }
    }

    function closePanels() {
        document.querySelectorAll('.panel').forEach(function (panel) {
            panel.hidden = true;
        });
    }

    function openPanel(name) {
        closePanels();
        var panel = document.getElementById('panel' + name.charAt(0).toUpperCase() + name.slice(1));
        if (panel) panel.hidden = false;
    }

    function renderFocus() {
        focusTime.textContent = pad(Math.floor(focusLeft / 60)) + ':' + pad(focusLeft % 60);
    }

    pinPad.addEventListener('click', function (event) {
        var button = event.target.closest('button');
        if (!button) return;
        if (button.dataset.digit) addDigit(button.dataset.digit);
        if (button.dataset.action === 'back') backspace();
        if (button.dataset.action === 'clear') clearPin();
    });

    document.addEventListener('keydown', function (event) {
        if (!lockScreen.hidden) {
            if (/^[0-9]$/.test(event.key)) addDigit(event.key);
            if (event.key === 'Backspace') backspace();
            if (event.key === 'Escape') clearPin();
        }
    });

    document.querySelectorAll('.tile').forEach(function (tile) {
        tile.addEventListener('click', function () {
            openPanel(tile.dataset.panel);
        });
    });

    document.querySelectorAll('[data-close]').forEach(function (button) {
        button.addEventListener('click', closePanels);
    });

    notesField.addEventListener('input', saveNotes);

    pulseOrb.addEventListener('click', function () {
        pulseMode = (pulseMode + 1) % 3;
        pulseOrb.classList.toggle('is-fast', pulseMode === 1);
        pulseOrb.classList.toggle('is-slow', pulseMode === 2);
        pulseMeta.textContent = pulseMode === 1 ? 'Irama cepat' : pulseMode === 2 ? 'Irama lambat' : 'Irama sedang';
    });

    document.getElementById('focusStart').addEventListener('click', function () {
        if (focusTimer) return;
        focusTimer = window.setInterval(function () {
            focusLeft -= 1;
            renderFocus();
            if (focusLeft <= 0) {
                window.clearInterval(focusTimer);
                focusTimer = null;
                focusLeft = 0;
                renderFocus();
            }
        }, 1000);
    });

    document.getElementById('focusReset').addEventListener('click', function () {
        window.clearInterval(focusTimer);
        focusTimer = null;
        focusLeft = 60;
        renderFocus();
    });

    invertBtn.addEventListener('click', function () {
        body.classList.toggle('is-invert');
    });

    lockBtn.addEventListener('click', function () {
        post(config.lockUrl).finally(function () {
            window.location.reload();
        });
    });

    document.addEventListener('pointermove', function (event) {
        glow.style.left = event.clientX + 'px';
        glow.style.top = event.clientY + 'px';
    });

    document.querySelectorAll('.tile, .clock-card').forEach(function (card) {
        card.addEventListener('pointermove', function (event) {
            var rect = card.getBoundingClientRect();
            var x = (event.clientX - rect.left) / rect.width - 0.5;
            var y = (event.clientY - rect.top) / rect.height - 0.5;
            card.style.transform = 'rotateX(' + (-y * 6) + 'deg) rotateY(' + (x * 8) + 'deg)';
        });
        card.addEventListener('pointerleave', function () {
            card.style.transform = '';
        });
    });

    renderFocus();

    if (config.unlocked) {
        showRoom();
    }
})();
