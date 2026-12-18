(() => {
    const root = document.getElementById('multi26');
    const data = JSON.parse(document.getElementById('kejurkot-data').textContent);
    const main = root.querySelector('main');
    const search = root.querySelector('input');
    const picker = root.querySelector('.sports');
    const motion = root.querySelector('.motion-switch');
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const sports = Object.entries(data.sports);
    const pages = ['home', 'schedule', 'results', 'standings'];
    const themes = [
        [/atletik/i, '#bcfa41', 'lightning-charge'],
        [/renang/i, '#45b3fb', 'water'],
        [/bulu|badminton/i, '#ad87ff', 'feather'],
        [/futsal|sepak/i, '#ff984b', 'bullseye'],
    ];
    const medals = ['Emas', 'Perak', 'Perunggu'];
    const medalColors = ['#edb230', '#aab7ca', '#cf8551'];
    const eventIndex = new Map(data.events.map(event => [Number(event.id), event]));
    const pageSize = 18;
    let sport = 0;
    let page = 'home';
    let limit = pageSize;
    let playing = !reduceMotion.matches;

    const escape = value => String(value ?? '').replace(/[&<>"']/g, character =>
        ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'})[character]);
    const icon = name => '<i class="bi bi-' + name + '" aria-hidden="true"></i>';
    const theme = id => themes.find(([pattern]) => pattern.test(data.sports[id] ?? '')) || [null, '#bcfa41', 'trophy'];
    const sportName = id => data.sports[id] ?? '';
    const scheduleText = event => [event.jadwal_hari, event.jadwal_waktu].filter(Boolean).join(' · ');
    const subtitle = event => [sportName(event.sport), event.kategori, event.babak].filter(Boolean).join(' · ');
    const finished = event => event.status === 'Selesai';
    const live = event => event.status === 'Berlangsung';
    const more = (target, label) => '<button type="button" class="more" data-page="' + target + '">' + label + ' →</button>';
    const empty = label => '<p class="empty">' + label + '</p>';
    const panel = (title, action, body) => '<section class="panel"><div class="line"><h2>' +
        title + '</h2>' + action + '</div>' + body + '</section>';
    const coin = index => '<span class="coin" style="background:' + medalColors[index] + '" aria-hidden="true"></span>';
    const sportIcon = id => '<span class="sporticon" style="--c:' + theme(id)[1] + '">' + icon(theme(id)[2]) + '</span>';

    picker.innerHTML = [['0', 'Semua cabor'], ...sports].map(([id, name]) =>
        '<button type="button" data-sport="' + Number(id) + '">' +
        icon(Number(id) ? theme(id)[2] : 'grid') + escape(name) + '</button>').join('');
    root.querySelector('.motes').innerHTML = Array.from({length: 12}, (_, i) =>
        '<i style="--x:' + (i * 37 % 100) + '%;--dur:' + (5 + i % 5) +
        's;--delay:-' + (i * .73) + 's"></i>').join('');

    function setMotion() {
        root.classList.toggle('paused', !playing);
        motion.setAttribute('aria-pressed', String(playing));
        motion.textContent = playing ? 'Ⅱ Aura aktif' : '▶ Aura dijeda';
    }

    function standings(events, short) {
        const schools = new Map();
        for (const event of events.filter(event => finished(event) && /^final$/i.test(event.babak ?? ''))) {
            for (const result of event.results) {
                const medal = medals.indexOf(result.medal);
                if (!result.schoolId || medal < 0) continue;
                if (!schools.has(result.schoolId)) {
                    schools.set(result.schoolId, {name: result.school, counts: [0, 0, 0]});
                }
                schools.get(result.schoolId).counts[medal]++;
            }
        }
        const rows = [...schools.values()].sort((a, b) => b.counts[0] - a.counts[0] ||
            b.counts[1] - a.counts[1] || b.counts[2] - a.counts[2] || a.name.localeCompare(b.name, 'id'));
        const table = rows.length ? '<table><thead><tr><th>#</th><th>Kontingen</th>' +
            medals.map((label, index) => '<th aria-label="' + label + '">' + coin(index) + '</th>').join('') +
            '<th>Total</th></tr></thead><tbody>' + rows.slice(0, short ? 5 : rows.length).map((row, index) =>
                '<tr' + (index === 0 ? ' class="rank"' : '') + '><td>' + (index + 1) + '</td><td>' +
                escape(row.name) + '</td>' + row.counts.map(count => '<td>' + count + '</td>').join('') +
                '<td>' + row.counts.reduce((a, b) => a + b, 0) + '</td></tr>').join('') + '</tbody></table>' :
            empty('Belum ada medali dari final yang selesai.');
        return panel(sport ? 'Klasemen medali' : 'Klasemen umum', short ? more('standings', 'Lengkap') : '', table);
    }

    function schedule(events, short) {
        const rows = short ? events.filter(live).slice(0, 5) : events.slice(0, limit);
        const body = rows.map(event => '<div class="row">' +
            (short ? sportIcon(event.sport) : '<time>Acara ' + escape(event.nomor_acara) + '</time>') +
            '<div class="fill"><b class="event-title">' + escape(event.nama_acara) + '</b><small>' +
            escape(subtitle(event)) + '</small><small>' + escape(scheduleText(event)) + '</small></div>' +
            (live(event) ? '<span class="badge">Berlangsung</span>' :
                '<small>' + escape(event.status || 'Belum dimulai') + '</small>') + '</div>').join('');
        const title = short ? 'Sedang berlangsung' : 'Jadwal pertandingan';
        return panel(title, short ? more('schedule', 'Semua jadwal') : '',
            (body || empty(short ? 'Belum ada pertandingan yang berlangsung.' : 'Jadwal belum tersedia.')) +
            (!short && events.length > limit ? showMore() : ''));
    }

    function results(events, short) {
        const available = events.filter(event => event.results.length)
            .sort((a, b) => b.lastResult.localeCompare(a.lastResult) || Number(b.nomor_acara) - Number(a.nomor_acara));
        const cards = available.slice(0, short ? 2 : limit).map(event => {
            const rows = [...event.results].sort((a, b) => (a.rank || Infinity) - (b.rank || Infinity));
            const showRows = list => list.map(row => '<div class="row"><div class="fill"><b>' +
                (row.rank ? escape(row.rank) + '. ' : '') + escape(row.name) + '</b><small>' + escape(row.school) +
                '</small></div><b>' + escape(row.mark) + '</b></div>').join('');
            return panel('<span class="flex">' + sportIcon(event.sport) +
                '<span class="event-title">' + escape(event.nama_acara) + '</span></span>',
                '<small>' + (finished(event) ? 'Selesai' : 'Sementara') + '</small>',
                '<small>' + escape(subtitle(event)) + '</small>' + showRows(rows.slice(0, 3)) +
                (rows.length > 3 ? '<details><summary>Hasil peserta lainnya (' + (rows.length - 3) +
                    ')</summary>' + showRows(rows.slice(3)) + '</details>' : ''));
        });
        return '<div class="line"><h2>' + (short ? 'Hasil terbaru' : 'Hasil pertandingan') + '</h2>' +
            (short ? more('results', 'Semua hasil') : '') + '</div>' +
            (cards.length ? '<div class="result-list' + (short ? ' grid' : '') + '">' + cards.join('') + '</div>' :
                empty('Belum ada hasil yang tercatat.')) + (!short && available.length > limit ? showMore() : '');
    }

    function showMore() {
        return '<div class="actions"><button type="button" class="more" data-more>Lihat lebih banyak ↓</button></div>';
    }

    function searchAthletes(query) {
        const matches = data.athletes.filter(athlete =>
            (!sport || athlete.sport === sport || athlete.entries.some(entry => eventIndex.get(entry.event)?.sport === sport)) &&
            [athlete.name, athlete.bib, athlete.school].some(value => String(value ?? '').toLowerCase().includes(query)));
        const rows = matches.slice(0, limit).map(athlete => {
            const entries = athlete.entries.map(entry => [entry, eventIndex.get(entry.event)])
                .filter(([, event]) => event && (!sport || event.sport === sport));
            return '<details class="athlete-entry"><summary>' + escape(athlete.name) +
                (athlete.bib ? ' · #' + escape(athlete.bib) : '') + ' · ' + escape(athlete.school) + '</summary>' +
                (entries.map(([entry, event]) => '<div class="row"><div class="fill"><b>' + escape(event.nama_acara) +
                    '</b><small>' + escape(scheduleText(event)) + '</small><small>' +
                    escape([entry.heat && 'Seri ' + entry.heat, entry.lane && 'Lintasan ' + entry.lane].filter(Boolean).join(' · ')) +
                    '</small></div><b>' + escape(entry.mark) + '</b></div>').join('') || empty('Jadwal belum tersedia.')) +
                '</details>';
        });
        return panel(matches.length + ' atlet ditemukan', '<button type="button" class="more" data-clear>Tutup pencarian</button>',
            (rows.join('') || empty('Tidak ada atlet yang cocok.')) + (matches.length > limit ? showMore() : ''));
    }

    function draw() {
        const events = data.events.filter(event => !sport || event.sport === sport);
        const query = search.value.trim().toLowerCase();
        root.style.setProperty('--glow', theme(sport)[1]);
        root.querySelectorAll('nav button').forEach(button => {
            const current = button.dataset.page === page;
            button.classList.toggle('on', current);
            button.setAttribute('aria-current', current ? 'page' : 'false');
        });
        picker.querySelectorAll('button').forEach(button =>
            button.setAttribute('aria-pressed', String(Number(button.dataset.sport) === sport)));
        const current = events.find(live);
        const next = events.find(event => !finished(event) && !live(event));
        const announcement = current || next;
        const message = root.querySelector('#panggil26');
        message.classList.add('announcement-text');
        message.textContent = announcement ?
            [current ? 'Sedang berlangsung' : 'Jadwal berikutnya', announcement.nama_acara, scheduleText(announcement)].filter(Boolean).join(' · ') :
            (events.length && events.every(finished) ? 'Pertandingan selesai. Lihat jadwal dan hasil kejuaraan.' : 'Jadwal pertandingan belum tersedia.');
        if (query) {
            main.innerHTML = searchAthletes(query);
        } else if (page === 'home') {
            main.innerHTML = '<div class="grid">' + schedule(events, true) + standings(events, true) +
                '</div><section class="results">' + results(events, true) + '</section>';
        } else {
            const views = {schedule, results, standings};
            main.innerHTML = views[page](events, false);
        }
    }

    root.addEventListener('click', event => {
        const button = event.target.closest('button');
        if (!button || button === motion) return;
        if (button.hasAttribute('data-more')) {
            limit += pageSize;
        } else if (button.hasAttribute('data-clear')) {
            search.value = '';
            search.focus();
        } else if (button.hasAttribute('data-sport')) {
            sport = Number(button.dataset.sport);
            limit = pageSize;
        } else if (pages.includes(button.dataset.page)) {
            page = button.dataset.page;
            search.value = '';
            limit = pageSize;
        } else {
            return;
        }
        draw();
        if (playing && !reduceMotion.matches) {
            main.animate([{opacity: .75, transform: 'translateY(5px)'}, {opacity: 1, transform: 'none'}], {duration: 240, easing: 'ease-out'});
        }
    });
    search.addEventListener('input', () => { limit = pageSize; draw(); });
    motion.addEventListener('click', () => { playing = !playing; setMotion(); });
    reduceMotion.addEventListener('change', () => { playing = !reduceMotion.matches; setMotion(); });
    setMotion();
    draw();
})();
