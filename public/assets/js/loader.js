/*
 * KbmLoader: full-page loader for slow requests (saving pieces, optimizing).
 *
 *   KbmLoader.show('optimize');   // or 'reoptimize', 'save'
 *   KbmLoader.hide();
 *
 * Links can use it without code: <a href="..." data-loader="optimize">.
 * The loader goes away by itself when the next page loads; it is also hidden
 * when the browser brings this page back from its back/forward cache.
 */
(function () {
    'use strict';

    const MODES = {
        save: {
            title: 'Saving your pieces',
            steps: ['Checking each row', 'Saving your pieces'],
            note: 'This only takes a moment.',
        },
        order: {
            title: 'Preparing your invoice',
            steps: ['Checking your cutting plan', 'Working out the price', 'Creating your invoice'],
            note: 'This only takes a moment.',
        },
        optimize: {
            title: 'Optimizing your cutting plan',
            steps: [
                'Saving your pieces',
                'Grouping identical sizes',
                'Following the grain on each board',
                'Fitting pieces into strips',
                'Trying other layouts to use fewer boards',
                'Drawing the cutting plan',
            ],
            note: 'Big jobs can take up to a minute. Please keep this page open.',
        },
        reoptimize: {
            title: 'Re-optimizing your cutting plan',
            steps: [
                'Saving your changes',
                'Grouping identical sizes',
                'Following the grain on each board',
                'Fitting pieces into strips',
                'Trying other layouts to use fewer boards',
                'Replacing the old cutting plan',
            ],
            note: 'Big jobs can take up to a minute. Please keep this page open.',
        },
    };
    const STEP_MS = 2600;   // time per step message; the last one stays
    const CLOCK_FROM = 3;   // show the elapsed time from this many seconds

    // A sheet with a few panels laid out in two strips (5 mm kerf gaps), plus the blade.
    const BOARD_SVG =
        '<svg class="kbm-loader-board" viewBox="-4 -4 248 158" aria-hidden="true" focusable="false">' +
            '<rect class="sheet" x="0" y="0" width="240" height="150" rx="2"/>' +
            '<g class="grain">' +
                [18, 36, 54, 72, 90, 108, 126].map((y) => `<line x1="4" y1="${y}" x2="236" y2="${y}"/>`).join('') +
            '</g>' +
            '<rect class="panel" x="6"   y="6"   width="100" height="60"/>' +
            '<rect class="panel" x="112" y="6"   width="70"  height="60"/>' +
            '<rect class="panel" x="188" y="6"   width="46"  height="60"/>' +
            '<rect class="panel" x="6"   y="72"  width="60"  height="72"/>' +
            '<rect class="panel" x="72"  y="72"  width="60"  height="72"/>' +
            '<rect class="panel" x="138" y="72"  width="96"  height="34"/>' +
            '<rect class="panel" x="138" y="112" width="96"  height="32"/>' +
            '<g class="blade">' +
                '<line class="glow" x1="0" y1="-2" x2="0" y2="152"/>' +
                '<line x1="0" y1="-2" x2="0" y2="152"/>' +
                '<circle cx="0" cy="-2" r="3"/>' +
            '</g>' +
        '</svg>';

    let root = null;
    let stepTimer = null;
    let clockTimer = null;

    function build() {
        if (root) return root;
        root = document.createElement('div');
        root.className = 'kbm-loader';
        root.setAttribute('role', 'status');
        root.setAttribute('aria-live', 'polite');
        root.innerHTML =
            '<div class="kbm-loader-card">' +
                BOARD_SVG +
                '<p class="kbm-loader-title"></p>' +
                '<p class="kbm-loader-step"></p>' +
                '<div class="kbm-loader-progress"><span></span></div>' +
                '<p class="kbm-loader-note"><span class="kbm-loader-text"></span>' +
                    '<span class="kbm-loader-time"></span></p>' +
            '</div>';
        document.body.appendChild(root);
        return root;
    }

    function setStep(el, text) {
        el.classList.add('is-changing');
        setTimeout(() => {
            el.textContent = text;
            el.classList.remove('is-changing');
        }, 200);
    }

    function show(mode) {
        const cfg = MODES[mode] || MODES.save;
        const el = build();
        const step = el.querySelector('.kbm-loader-step');
        const time = el.querySelector('.kbm-loader-time');

        stop();
        el.querySelector('.kbm-loader-title').textContent = cfg.title;
        el.querySelector('.kbm-loader-text').textContent = cfg.note;
        step.textContent = cfg.steps[0];
        time.textContent = '';

        let i = 0;
        stepTimer = setInterval(() => {
            if (i >= cfg.steps.length - 1) { clearInterval(stepTimer); return; }
            setStep(step, cfg.steps[++i]);
        }, STEP_MS);

        const started = Date.now();
        clockTimer = setInterval(() => {
            const s = Math.floor((Date.now() - started) / 1000);
            if (s >= CLOCK_FROM) time.textContent = `${s} s`;
        }, 1000);

        document.body.classList.add('kbm-loading');
        document.body.setAttribute('aria-busy', 'true');
        // Next frame, so the fade-in runs.
        requestAnimationFrame(() => el.classList.add('is-active'));
    }

    function stop() {
        clearInterval(stepTimer);
        clearInterval(clockTimer);
    }

    function hide() {
        stop();
        if (root) root.classList.remove('is-active');
        document.body.classList.remove('kbm-loading');
        document.body.removeAttribute('aria-busy');
    }

    // Links: <a data-loader="optimize">. Ignore new-tab clicks and downloads.
    document.addEventListener('click', (e) => {
        const a = e.target.closest('a[data-loader]');
        if (!a || e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
        if (a.target === '_blank' || a.hasAttribute('download')) return;
        show(a.getAttribute('data-loader'));
    });

    // Back/forward cache: the page can come back with the loader still showing.
    window.addEventListener('pageshow', (e) => { if (e.persisted) hide(); });

    window.KbmLoader = { show, hide };
})();
