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
        var days = [];
        var run = 0;

        while (cursor <= end) {
            var key = dateKey(cursor.getFullYear(), cursor.getMonth() + 1, cursor.getDate());
            var status = marks[key] || '';
            var endKey = dateKey(end.getFullYear(), end.getMonth() + 1, end.getDate());
            if (status === 'off') run += 1;
            else if (!(status === '' && key === endKey)) run = 0;
            days.push({
                key: key,
                status: status,
                streak: status === 'off' ? run : 0
            });
            cursor.setDate(cursor.getDate() + 1);
        }

        return days.length > 90 ? days.slice(-90) : days;
    }

    function renderChart(days) {
        var chart = document.getElementById('streakChart');
        var peak = 1;
        days.forEach(function (day) {
            if (day.streak > peak) peak = day.streak;
        });

        chart.innerHTML = days.map(function (day, index) {
            var height = day.streak > 0 ? Math.max(12, Math.round((day.streak / peak) * 100)) : 8;
            var kind = day.status === 'main' ? 'is-main' : day.status === 'off' ? 'is-off' : 'is-empty';
            var label = Number(day.key.slice(8)) + ' ' + MONTHS[Number(day.key.slice(5, 7)) - 1];
            return '<span class="bar ' + kind + '" style="height:' + height + '%;animation-delay:' + Math.min(index * 18, 360) + 'ms" title="' + label + '"></span>';
        }).join('');

        var caption = document.getElementById('chartCaption');
        if (!days.length) {
            caption.textContent = 'Belum ada hari tercatat.';
            return;
        }
        var first = days[0].key;
        var last = days[days.length - 1].key;
        caption.textContent = days.length === 90
            ? '90 hari terakhir'
            : Number(first.slice(8)) + ' ' + MONTHS[Number(first.slice(5, 7)) - 1] + ' – ' + Number(last.slice(8)) + ' ' + MONTHS[Number(last.slice(5, 7)) - 1];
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

    pinPad.addEventListener('click', function (event) {
        var button = event.target.closest('button');
        if (!button) return;
        if (button.dataset.digit) addDigit(button.dataset.digit);
        if (button.dataset.action === 'back') backspace();
        if (button.dataset.action === 'clear') clearPin();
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
