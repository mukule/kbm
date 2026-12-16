/*
 * Optimization result page: layout carousel with search.
 *
 * Search text per layout is built on the server (OptimizeController::layoutSearchText):
 * layout number, board, sheet size, every part size both ways round ("600x400") and refs.
 * While a search or board filter is active, Previous/Next step through the matches.
 * The open layout is kept in the address (#layout-12) so a refresh or shared link lands on it.
 */
(function () {
    'use strict';

    const carouselEl = document.getElementById('optimizationCarousel');
    if (!carouselEl || typeof bootstrap === 'undefined') return;

    const items = Array.from(carouselEl.querySelectorAll('.carousel-item'));
    if (!items.length) return;

    const carousel = bootstrap.Carousel.getOrCreateInstance(carouselEl, { interval: false, touch: true, keyboard: false });
    const q = document.getElementById('layout-q');
    const board = document.getElementById('layout-board');
    const wrap = document.getElementById('layout-results-wrap');
    const list = document.getElementById('layout-results');
    const count = document.getElementById('layout-results-count');
    const clear = document.getElementById('layout-clear');
    const position = document.getElementById('layout-position');
    const MAX_SHOWN = 60;

    const layouts = items.map((el, i) => ({
        i,
        el,
        number: parseInt(el.dataset.number, 10),
        sheet: el.dataset.sheet || '',
        occurrences: el.dataset.occurrences,
        panels: el.dataset.panels,
        waste: el.dataset.waste,
        text: el.dataset.search || '',
    }));

    let current = items.findIndex((el) => el.classList.contains('active'));
    let matches = null; // null = no filter; otherwise layout indexes in order

    // ---------- helpers ----------
    const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    // "600 X 400 mm", "600×400", "#12" -> tokens like ["600x400"], ["12"]
    function tokens(value) {
        return value.toLowerCase()
            .replace(/[×*]/g, 'x')
            .replace(/(\d)\s*x\s*(\d)/g, '$1x$2')
            .replace(/\bmm\b/g, ' ')
            .replace(/#/g, ' ')
            .split(/\s+/)
            .filter(Boolean)
            .filter((t) => t !== 'layout');
    }

    function goTo(i, flash) {
        if (i < 0 || i >= items.length) return;
        if (i !== current) carousel.to(i);
        else update(i);
        if (flash) {
            const el = items[i];
            el.classList.remove('just-found');
            void el.offsetWidth; // restart the animation
            el.classList.add('just-found');
            setTimeout(() => el.classList.remove('just-found'), 1300);
        }
    }

    function update(i) {
        current = i;
        const l = layouts[i];
        let text = `Layout ${l.number} of ${items.length}`;
        if (matches && matches.length) {
            const m = matches.indexOf(i);
            text += m >= 0 ? ` · match ${m + 1} of ${matches.length}` : ` · ${matches.length} matches`;
        }
        position.textContent = text;
        list.querySelectorAll('.list-group-item').forEach((a) => {
            const on = parseInt(a.dataset.index, 10) === i;
            a.classList.toggle('active', on);
            a.setAttribute('aria-current', on ? 'true' : 'false');
        });
        history.replaceState(null, '', `#layout-${l.number}`);
    }

    // Which part sizes matched, to show in the result ("600x400").
    function hits(l, toks) {
        const sizes = toks.filter((t) => /^\d+(\.\d+)?x\d+(\.\d+)?$/.test(t) && l.text.includes(t));
        return Array.from(new Set(sizes));
    }

    // ---------- search ----------
    function search() {
        const toks = tokens(q.value);
        const sheet = board.value;

        if (!toks.length && !sheet) {
            matches = null;
            wrap.classList.add('d-none');
            list.innerHTML = '';
            update(current);
            return;
        }

        let found = layouts.filter((l) => (!sheet || l.sheet === sheet) && toks.every((t) => l.text.includes(t)));

        // A lone number: the layout with that number comes first.
        if (toks.length === 1 && /^\d+$/.test(toks[0])) {
            const n = parseInt(toks[0], 10);
            const exact = layouts.find((l) => l.number === n && (!sheet || l.sheet === sheet));
            found = found.filter((l) => l !== exact);
            if (exact) found.unshift(exact);
        }

        matches = found.map((l) => l.i);
        count.textContent = found.length
            ? `${found.length} layout${found.length === 1 ? '' : 's'} found${found.length > MAX_SHOWN ? `, showing the first ${MAX_SHOWN}` : ''}`
            : 'No layouts match. Try a layout number, a size like 600x400, or a ref.';

        list.innerHTML = found.slice(0, MAX_SHOWN).map((l) => {
            const h = hits(l, toks);
            return `<button type="button" class="list-group-item list-group-item-action" data-index="${l.i}">` +
                `<span class="lr-num">#${l.number}</span>` +
                `<span class="lr-main"><span class="lr-sheet">${esc(l.sheet)}</span>` +
                `<span class="lr-meta">x${esc(l.occurrences)} · ${esc(l.panels)} panels · ${esc(l.waste)}% waste` +
                (h.length ? ` · <span class="lr-hit">${esc(h.join(', '))}</span>` : '') +
                `</span></span><i class="bi bi-chevron-right text-muted"></i></button>`;
        }).join('');
        wrap.classList.remove('d-none');
        update(current);
    }

    let timer;
    q.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(search, 120); });
    board.addEventListener('change', () => {
        search();
        if (matches && matches.length && !matches.includes(current)) goTo(matches[0], true);
    });

    // Enter: open the first match.
    q.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            clearTimeout(timer);
            search();
            if (matches && matches.length) open(matches[0]);
        } else if (e.key === 'Escape') {
            reset();
        }
    });

    function open(i) {
        goTo(i, true);
        // On phones the drawing sits below the results: bring it into view.
        if (window.matchMedia('(max-width: 991.98px)').matches) {
            document.getElementById('layout-position').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    list.addEventListener('click', (e) => {
        const a = e.target.closest('[data-index]');
        if (a) open(parseInt(a.dataset.index, 10));
    });

    function reset() {
        q.value = '';
        board.value = '';
        search();
    }
    clear.addEventListener('click', () => { reset(); q.focus(); });

    // ---------- navigation ----------
    function step(dir) {
        if (matches && matches.length) {
            const m = matches.indexOf(current);
            const next = m < 0
                ? (dir > 0 ? matches.find((i) => i > current) ?? matches[0] : [...matches].reverse().find((i) => i < current) ?? matches[matches.length - 1])
                : matches[(m + dir + matches.length) % matches.length];
            goTo(next, false);
        } else {
            dir > 0 ? carousel.next() : carousel.prev();
        }
    }
    document.getElementById('prevSlide').addEventListener('click', () => step(-1));
    document.getElementById('nextSlide').addEventListener('click', () => step(1));

    // Arrow keys when not typing.
    document.addEventListener('keydown', (e) => {
        if (e.target.closest('input, select, textarea, [contenteditable]')) return;
        if (e.key === 'ArrowLeft') step(-1);
        if (e.key === 'ArrowRight') step(1);
    });

    carouselEl.addEventListener('slid.bs.carousel', (e) => update(e.to));

    // ---------- start: open the layout named in the address ----------
    const m = location.hash.match(/^#layout-(\d+)$/);
    const start = m ? layouts.findIndex((l) => l.number === parseInt(m[1], 10)) : -1;
    if (start > 0) {
        // Jump without the slide animation.
        items[current].classList.remove('active');
        items[start].classList.add('active');
        current = start;
    }
    update(current);
})();
