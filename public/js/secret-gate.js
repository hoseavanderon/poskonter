(function () {
    var config = window.SECRET_GATE || {};
    var body = document.body;
    var lockScreen = document.getElementById('lockScreen');
    var welcomeScreen = document.getElementById('welcomeScreen');
    var roomScreen = document.getElementById('roomScreen');
    var pinPad = document.getElementById('pinPad');
    var pinDots = document.getElementById('pinDots');
    var pinStatus = document.getElementById('pinStatus');
    var yearGrid = document.getElementById('yearGrid');
    var chooser = document.getElementById('dayChooser');
    var clockTime = document.getElementById('clockTime');
    var clockDate = document.getElementById('clockDate');
    var calendarView = document.getElementById('calendarView');
    var reportView = document.getElementById('reportView');
    var showCalendar = document.getElementById('showCalendar');
    var showReport = document.getElementById('showReport');
    var lockBtn = document.getElementById('lockBtn');
    var csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    var MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    var TARGET_DAYS = 183;
    var ICON_MAIN = '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 7l10 10M17 7L7 17"/></svg>';
    var ICON_OFF = '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M5.5 12.5l4.2 4.2L18.5 7.5"/></svg>';
    var pin = '';
    var busy = false;
    var marks = Object.assign({}, config.marks || {});
    var today = new Date();
    var clockStarted = false;

    function pad(value) {
        return String(value).padStart(2, '0');
    }

    function dateKey(year, month, day) {
        return year + '-' + pad(month) + '-' + pad(day);
    }

    function endYear(now) {
        return Math.max(2027, now.getFullYear());
    }

    function renderDots() {
        pinDots.querySelectorAll('span').forEach(function (dot, index) {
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
        renderCalendar();
        renderReport();
    }

    function startClock() {
        if (clockStarted) return;
        clockStarted = true;

        function tick() {
            var now = new Date();
            clockTime.textContent = pad(now.getHours()) + ':' + pad(now.getMinutes()) + ':' + pad(now.getSeconds());
            clockDate.textContent = now.toLocaleDateString('id-ID', {
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            });
        }

        tick();
        window.setInterval(tick, 1000);
    }

    function playWelcome() {
        lockScreen.hidden = true;
        roomScreen.hidden = true;
        welcomeScreen.hidden = false;
        welcomeScreen.classList.remove('is-play');
        void welcomeScreen.offsetWidth;
        welcomeScreen.classList.add('is-play');
        window.setTimeout(showRoom, 1680);
    }

    function buzz(kind) {
        if (typeof navigator.vibrate !== 'function') return;
        try {
            if (kind === 'error') navigator.vibrate([24, 36, 24, 36, 36]);
            else if (kind === 'ok') navigator.vibrate(18);
            else navigator.vibrate(12);
        } catch (error) {}
    }

    function failPin() {
        lockScreen.classList.remove('is-ok');
        lockScreen.classList.add('is-wrong');
        buzz('error');
        setStatus('PIN salah. Coba lagi.');
        window.setTimeout(function () {
            pin = '';
            renderDots();
            lockScreen.classList.remove('is-wrong');
            setStatus('Tekan tombol PIN di bawah');
            busy = false;
        }, 460);
    }

    function submitPin() {
        if (busy || pin.length !== 4) return;
        busy = true;

        if (pin !== String(config.pin || '')) {
            failPin();
            return;
        }

        lockScreen.classList.add('is-ok');
        buzz('ok');
        setStatus('PIN benar');
        post(config.unlockUrl, { pin: pin })
            .then(function (response) { return response.ok ? response.json() : null; })
            .then(function (data) {
                if (data && data.marks) marks = data.marks;
            })
            .catch(function () {})
            .finally(playWelcome);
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

    function monthMarkup(year, month) {
        var first = new Date(year, month - 1, 1);
        var lead = (first.getDay() + 6) % 7;
        var count = new Date(year, month, 0).getDate();
        var todayKey = dateKey(today.getFullYear(), today.getMonth() + 1, today.getDate());
        var picked = chooser.dataset.date || '';
        var days = '';

        for (var blank = 0; blank < lead; blank++) {
            days += '<div class="day is-empty"></div>';
        }

        for (var day = 1; day <= count; day++) {
            var key = dateKey(year, month, day);
            var beforeStart = key < '2026-12-10';
            var future = key > todayKey;
            var locked = beforeStart || future;
            var status = locked ? '' : (marks[key] || '');
            var state = status === 'main' ? ' is-main' : status === 'off' ? ' is-off' : '';
            var todayClass = key === todayKey ? ' is-today' : '';
            var pickedClass = key === picked ? ' is-picked' : '';
            var glyph = status === 'main' ? ICON_MAIN : '';
            days += '<button type="button" class="day' + state + todayClass + pickedClass + (beforeStart ? ' is-locked' : '') + (future ? ' is-future' : '') + '" data-date="' + key + '"' + (locked ? ' disabled' : '') + '>' +
                '<span class="day-num">' + day + '</span>' +
                '<span class="day-glyph">' + glyph + '</span>' +
                '</button>';
        }

        return '<article class="month"><h2>' + MONTHS[month - 1] + ' ' + year + '</h2>' +
            '<div class="weekdays" aria-hidden="true"><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span></div>' +
            '<div class="days">' + days + '</div></article>';
    }

    function renderCalendar() {
        today = new Date();
        var html = '';
        var end = endYear(today);
        var year = 2026;
        var month = 12;

        while (year < end || (year === end && month <= 12)) {
            html += monthMarkup(year, month);
            month += 1;
            if (month > 12) {
                month = 1;
                year += 1;
            }
        }

        yearGrid.innerHTML = html;
    }

    function closeChooser() {
        chooser.classList.remove('is-open', 'is-above');
        chooser.dataset.date = '';
        yearGrid.querySelectorAll('.day.is-picked').forEach(function (day) {
            day.classList.remove('is-picked');
        });
    }

    function openChooser(dayEl) {
        var box = dayEl.getBoundingClientRect();
        var top = box.bottom + 8;
        var above = top + 64 > window.innerHeight;
        chooser.style.left = (box.left + box.width / 2) + 'px';
        chooser.style.top = (above ? box.top - 8 : top) + 'px';
        chooser.classList.toggle('is-above', above);
        chooser.dataset.date = dayEl.dataset.date;
        yearGrid.querySelectorAll('.day.is-picked').forEach(function (day) {
            day.classList.remove('is-picked');
        });
        dayEl.classList.add('is-picked');
        chooser.classList.remove('is-open');
        void chooser.offsetWidth;
        chooser.classList.add('is-open');
    }

    function streakCount() {
        today = new Date();
        var cursor = new Date(today.getFullYear(), today.getMonth(), today.getDate());
        var key = dateKey(cursor.getFullYear(), cursor.getMonth() + 1, cursor.getDate());
        if (marks[key] === 'main') return 0;
        if (marks[key] !== 'off') cursor.setDate(cursor.getDate() - 1);

        var total = 0;
        while (total < 4000) {
            key = dateKey(cursor.getFullYear(), cursor.getMonth() + 1, cursor.getDate());
            if (marks[key] !== 'off') break;
            total += 1;
            cursor.setDate(cursor.getDate() - 1);
        }
        return total;
    }

    function chartDays() {
        var cursor = new Date(2026, 11, 10);
        var end = new Date(today.getFullYear(), today.getMonth(), today.getDate());
        var endKey = dateKey(end.getFullYear(), end.getMonth() + 1, end.getDate());
        var days = [];
        var run = 0;

        while (cursor <= end) {
            var key = dateKey(cursor.getFullYear(), cursor.getMonth() + 1, cursor.getDate());
            var status = marks[key] || '';
            if (status === 'off') run += 1;
            else if (status === 'main' || key !== endKey) run = 0;
            days.push({ key: key, status: status, streak: run });
            cursor.setDate(cursor.getDate() + 1);
        }

        return days.length > 90 ? days.slice(-90) : days;
    }

    function smoothLine(points) {
        if (points.length === 1) {
            var only = points[0];
            return 'M ' + (only.x - 28).toFixed(1) + ' ' + only.y.toFixed(1) + ' L ' + (only.x + 28).toFixed(1) + ' ' + only.y.toFixed(1);
        }

        var path = 'M ' + points[0].x.toFixed(1) + ' ' + points[0].y.toFixed(1);
        for (var index = 0; index < points.length - 1; index++) {
            var prev = points[Math.max(0, index - 1)];
            var current = points[index];
            var next = points[index + 1];
            var after = points[Math.min(points.length - 1, index + 2)];
            var c1x = current.x + (next.x - prev.x) / 6;
            var c1y = current.y + (next.y - prev.y) / 6;
            var c2x = next.x - (after.x - current.x) / 6;
            var c2y = next.y - (after.y - current.y) / 6;
            path += ' C ' + c1x.toFixed(1) + ' ' + c1y.toFixed(1) + ', ' + c2x.toFixed(1) + ' ' + c2y.toFixed(1) + ', ' + next.x.toFixed(1) + ' ' + next.y.toFixed(1);
        }
        return path;
    }

    function bindChart(chart) {
        if (chart.dataset.bound) return;
        chart.dataset.bound = '1';

        chart.addEventListener('pointermove', function (event) {
            var points = chart._points || [];
            var svg = chart.querySelector('svg');
            var tip = chart.querySelector('.stock-tip');
            var guide = chart.querySelector('.stock-guide');
            if (!points.length || !svg || !tip || !guide) return;

            var rect = svg.getBoundingClientRect();
            var x = ((event.clientX - rect.left) / rect.width) * 640;
            var nearest = points[0];
            var best = Infinity;
            points.forEach(function (point) {
                var gap = Math.abs(point.x - x);
                if (gap < best) {
                    best = gap;
                    nearest = point;
                }
            });

            guide.setAttribute('x1', nearest.x);
            guide.setAttribute('x2', nearest.x);
            guide.classList.add('is-on');
            tip.hidden = false;
            tip.textContent = Number(nearest.key.slice(8)) + ' ' + MONTHS[Number(nearest.key.slice(5, 7)) - 1] + ' · ' + nearest.streak + ' hari';
            tip.style.left = ((nearest.x / 640) * rect.width) + 'px';
        });

        chart.addEventListener('pointerleave', function () {
            var guide = chart.querySelector('.stock-guide');
            var tip = chart.querySelector('.stock-tip');
            if (guide) guide.classList.remove('is-on');
            if (tip) tip.hidden = true;
        });
    }

    function renderChart(days) {
        var chart = document.getElementById('streakChart');
        var caption = document.getElementById('chartCaption');
        if (!days.length) {
            chart.innerHTML = '';
            chart._points = [];
            caption.textContent = 'Belum ada hari tercatat.';
            return;
        }

        var width = 640;
        var height = 176;
        var padX = 16;
        var padTop = 24;
        var padBottom = 20;
        var peak = 1;
        days.forEach(function (day) {
            if (day.streak > peak) peak = day.streak;
        });

        var coords = days.map(function (day, index) {
            var x = days.length === 1 ? width / 2 : padX + (index / (days.length - 1)) * (width - padX * 2);
            var y = padTop + (1 - day.streak / peak) * (height - padTop - padBottom);
            return { x: x, y: y, key: day.key, streak: day.streak, status: day.status };
        });
        var line = smoothLine(coords);
        var floor = height - padBottom;
        var area = line + ' L ' + coords[coords.length - 1].x.toFixed(1) + ' ' + floor + ' L ' + coords[0].x.toFixed(1) + ' ' + floor + ' Z';
        var last = coords[coords.length - 1];
        var up = last.status !== 'main';
        var color = up ? '#30d158' : '#ff453a';
        var grids = [0, 0.5, 1].map(function (step) {
            var y = padTop + (1 - step) * (height - padTop - padBottom);
            return '<line class="stock-grid" x1="' + padX + '" x2="' + (width - padX) + '" y1="' + y.toFixed(1) + '" y2="' + y.toFixed(1) + '"></line>';
        }).join('');

        chart.classList.toggle('is-up', up);
        chart.classList.toggle('is-down', !up);
        chart._points = coords;
        chart.innerHTML =
            '<svg viewBox="0 0 ' + width + ' ' + height + '" role="img" aria-label="Grafik streak">' +
                '<defs><linearGradient id="stockFill" x1="0" y1="0" x2="0" y2="1">' +
                    '<stop offset="0%" stop-color="' + color + '" stop-opacity="0.42"></stop>' +
                    '<stop offset="100%" stop-color="' + color + '" stop-opacity="0"></stop>' +
                '</linearGradient></defs>' +
                grids +
                '<path class="stock-area" d="' + area + '"></path>' +
                '<path class="stock-line" d="' + line + '"></path>' +
                '<line class="stock-guide" x1="0" x2="0" y1="' + padTop + '" y2="' + floor + '"></line>' +
                '<circle class="stock-pulse" cx="' + last.x.toFixed(1) + '" cy="' + last.y.toFixed(1) + '" r="4">' +
                    '<animate attributeName="r" values="4;16" dur="1.6s" begin="0.9s" repeatCount="indefinite"></animate>' +
                    '<animate attributeName="opacity" values="0.45;0" dur="1.6s" begin="0.9s" repeatCount="indefinite"></animate>' +
                '</circle>' +
                '<circle class="stock-dot" cx="' + last.x.toFixed(1) + '" cy="' + last.y.toFixed(1) + '" r="4"></circle>' +
            '</svg>' +
            '<div class="stock-tip" hidden></div>';

        var path = chart.querySelector('.stock-line');
        var length = path.getTotalLength() || 1;
        path.style.strokeDasharray = String(length);
        path.style.strokeDashoffset = String(length);
        window.requestAnimationFrame(function () {
            window.requestAnimationFrame(function () {
                path.style.strokeDashoffset = '0';
            });
        });
        bindChart(chart);

        var first = days[0].key;
        var end = days[days.length - 1].key;
        caption.textContent = days.length === 90
            ? '90 hari terakhir'
            : Number(first.slice(8)) + ' ' + MONTHS[Number(first.slice(5, 7)) - 1] + ' – ' + Number(end.slice(8)) + ' ' + MONTHS[Number(end.slice(5, 7)) - 1];
    }

    function renderRing(streak) {
        var ring = document.getElementById('streakRing');
        var radius = 36;
        var length = 2 * Math.PI * radius;
        var ratio = Math.min(1, streak / TARGET_DAYS);
        var shown = streak === 0 ? 0 : Math.max(ratio, 0.045);
        var offset = length - (shown * length);
        ring.innerHTML = '<svg viewBox="0 0 88 88" aria-hidden="true"><circle class="ring-track" cx="44" cy="44" r="36"></circle><circle class="ring-value" cx="44" cy="44" r="36" stroke-dasharray="' + length.toFixed(2) + '" stroke-dashoffset="' + length.toFixed(2) + '"></circle></svg><strong>' + Math.round(ratio * 100) + '%</strong>';
        var value = ring.querySelector('.ring-value');
        window.requestAnimationFrame(function () {
            window.requestAnimationFrame(function () {
                value.style.strokeDashoffset = offset.toFixed(2);
            });
        });
        document.getElementById('streakFill').style.width = (shown * 100) + '%';
    }

    function renderReport() {
        today = new Date();
        var todayKey = dateKey(today.getFullYear(), today.getMonth() + 1, today.getDate());
        var monthMain = 0;
        var monthOff = 0;
        var yearMain = 0;
        var yearOff = 0;
        var year = String(today.getFullYear());
        var month = year + '-' + pad(today.getMonth() + 1);

        Object.keys(marks).forEach(function (date) {
            if (date < '2026-12-10' || date > todayKey) return;
            if (marks[date] !== 'main' && marks[date] !== 'off') return;
            if (date.slice(0, 7) === month) {
                if (marks[date] === 'main') monthMain += 1;
                else monthOff += 1;
            }
            if (date.slice(0, 4) === year) {
                if (marks[date] === 'main') yearMain += 1;
                else yearOff += 1;
            }
        });

        document.getElementById('reportMonth').textContent = MONTHS[today.getMonth()] + ' ' + today.getFullYear();
        document.getElementById('reportYear').textContent = String(today.getFullYear());
        document.getElementById('monthMain').textContent = String(monthMain);
        document.getElementById('monthOff').textContent = String(monthOff);
        document.getElementById('yearMain').textContent = String(yearMain);
        document.getElementById('yearOff').textContent = String(yearOff);

        var streak = streakCount();
        var left = Math.max(0, TARGET_DAYS - streak);
        document.getElementById('streakCount').textContent = String(streak);
        document.getElementById('streakLeft').textContent = left === 0
            ? 'Target 6 bulan tidak main sudah tercapai.'
            : left + ' hari lagi menuju 6 bulan tidak main.';
        renderRing(streak);
        renderChart(chartDays());
    }

    function setMark(date, status) {
        var todayKey = dateKey(today.getFullYear(), today.getMonth() + 1, today.getDate());
        if (date < '2026-12-10' || date > todayKey) return;
        var next = marks[date] === status ? 'clear' : status;
        if (next === 'clear') delete marks[date];
        else marks[date] = next;
        renderCalendar();
        renderReport();

        post(config.saveUrl, { date: date, status: next })
            .then(function (response) { return response.ok ? response.json() : null; })
            .then(function (data) {
                if (data && data.marks) {
                    marks = data.marks;
                    renderCalendar();
                    renderReport();
                }
            })
            .catch(function () {});
    }

    function showTab(report) {
        calendarView.hidden = report;
        reportView.hidden = !report;
        var pane = report ? reportView : calendarView;
        pane.classList.remove('is-in');
        void pane.offsetWidth;
        pane.classList.add('is-in');
        showCalendar.classList.toggle('is-active', !report);
        showReport.classList.toggle('is-active', report);
        showCalendar.setAttribute('aria-selected', String(!report));
        showReport.setAttribute('aria-selected', String(report));
    }

    var ignoreClick = false;

    function releasePad() {
        pinPad.querySelectorAll('.is-pressed').forEach(function (button) {
            button.classList.remove('is-pressed');
        });
    }

    function pressPad(button) {
        if (!button || busy) return;
        button.classList.add('is-pressed');
        buzz('tap');
        if (button.dataset.digit) addDigit(button.dataset.digit);
        if (button.dataset.action === 'back') backspace();
        if (button.dataset.action === 'clear') clearPin();
    }

    pinPad.addEventListener('pointerdown', function (event) {
        if (event.pointerType === 'mouse' && event.button !== 0) return;
        var button = event.target.closest('button');
        if (!button) return;
        event.preventDefault();
        ignoreClick = true;
        pressPad(button);
        window.setTimeout(function () { ignoreClick = false; }, 500);
    });

    pinPad.addEventListener('pointerup', releasePad);
    pinPad.addEventListener('pointercancel', releasePad);
    pinPad.addEventListener('pointerleave', releasePad);

    pinPad.addEventListener('click', function (event) {
        var button = event.target.closest('button');
        if (!button) return;
        if (ignoreClick) {
            ignoreClick = false;
            return;
        }
        pressPad(button);
    });

    document.addEventListener('keydown', function (event) {
        if (lockScreen.hidden) return;
        if (/^[0-9]$/.test(event.key)) addDigit(event.key);
        if (event.key === 'Backspace') backspace();
        if (event.key === 'Escape') clearPin();
    });

    yearGrid.addEventListener('click', function (event) {
        var day = event.target.closest('.day');
        if (!day || !day.dataset.date || day.disabled || day.classList.contains('is-locked') || day.classList.contains('is-future')) return;
        if (chooser.classList.contains('is-open') && chooser.dataset.date === day.dataset.date) {
            closeChooser();
            return;
        }
        openChooser(day);
    });

    chooser.addEventListener('click', function (event) {
        var button = event.target.closest('.opt');
        if (!button || !chooser.dataset.date) return;
        var date = chooser.dataset.date;
        closeChooser();
        setMark(date, button.dataset.status);
    });

    document.addEventListener('click', function (event) {
        if (!chooser.classList.contains('is-open')) return;
        if (chooser.contains(event.target) || event.target.closest('.day')) return;
        closeChooser();
    });

    showCalendar.addEventListener('click', function () { showTab(false); });
    showReport.addEventListener('click', function () { showTab(true); });

    lockBtn.addEventListener('click', function () {
        post(config.lockUrl).finally(function () {
            window.location.reload();
        });
    });

    window.addEventListener('scroll', function () {
        if (chooser.classList.contains('is-open')) closeChooser();
    }, true);

    if (config.unlocked) {
        showRoom();
    }
})();
