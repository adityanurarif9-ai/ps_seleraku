(() => {
    const root = document.documentElement;
    const bar = document.querySelector('.page-loading');
    const fill = bar?.querySelector('[data-loading-fill]');
    const number = bar?.querySelector('[data-loading-percent]');
    const storageKey = 'ps-navigation-progress';
    let recovery, tick, dismissal, active = false, progress = 0;
    const paint = value => {
        progress = value;
        if (number) number.textContent = value + '%';
        if (fill) fill.style.transform = 'scaleX(' + value / 100 + ')';
        bar?.setAttribute('aria-valuenow', String(value));
    };
    const clearButtons = () => document.querySelectorAll('[data-loading="true"]').forEach(button => {
        delete button.dataset.loading;
        button.removeAttribute('aria-busy');
    });
    const forgetNavigation = () => { try { sessionStorage.removeItem(storageKey); } catch (_) {} };
    const reset = () => {
        active = false;
        root.classList.remove('is-navigating');
        if (bar) bar.hidden = true;
        clearTimeout(recovery); clearTimeout(tick); clearTimeout(dismissal);
        clearButtons(); forgetNavigation();
    };
    const finish = () => {
        clearTimeout(recovery); clearTimeout(tick); clearTimeout(dismissal);
        clearButtons(); forgetNavigation();
        if (!active) { reset(); return; }
        active = false;
        paint(100);
        dismissal = window.setTimeout(reset, 240);
    };
    // This is estimated navigation progress, not a measurement of downloaded bytes.
    const advance = () => {
        if (!active) return;
        paint(Math.min(90, progress + Math.max(1, Math.round((90 - progress) / 7))));
        if (progress < 90) tick = window.setTimeout(advance, 180);
    };
    const begin = (button, navigation = false, resume = false) => {
        if (button) { button.dataset.loading = 'true'; button.setAttribute('aria-busy', 'true'); }
        if (navigation) { try { sessionStorage.setItem(storageKey, String(Date.now())); } catch (_) {} }
        if (active) return;
        clearTimeout(dismissal);
        active = true;
        root.classList.add('is-navigating');
        if (bar) bar.hidden = false;
        paint(resume ? 65 : 0);
        tick = window.setTimeout(advance, 100);
        recovery = window.setTimeout(reset, 15000);
    };
    const endWelcome = () => root.classList.remove('app-booting');
    const welcomeLeft = Math.max(0, (window.psWelcomeUntil || 0) - Date.now());
    if (welcomeLeft) window.setTimeout(endWelcome, welcomeLeft); else endWelcome();
    try {
        const started = Number(sessionStorage.getItem(storageKey));
        if (started > 0 && Date.now() - started < 15000) begin(null, false, true);
        else forgetNavigation();
    } catch (_) {}
    window.addEventListener('pageshow', (event = {}) => { if (event.persisted) { reset(); endWelcome(); } else finish(); });
    window.addEventListener('load', finish, { once: true });
    window.addEventListener('offline', reset);
    window.addEventListener('pagehide', () => { clearTimeout(tick); clearTimeout(recovery); clearTimeout(dismissal); });
    if (document.readyState === 'complete') finish();

    document.addEventListener('click', event => {
        if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const link = event.target.closest?.('a[href]');
        if (!link || link.hasAttribute('data-no-loading') || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
        const url = new URL(link.href, location.href);
        if (url.origin !== location.origin || !['http:', 'https:'].includes(url.protocol) || (url.hash && url.pathname === location.pathname && url.search === location.search)) return;
        queueMicrotask(() => { if (!event.defaultPrevented) begin(null, true); });
    });
    document.addEventListener('ps:loading', event => { if (event.detail?.active) begin(event.detail.button); else finish(); });
    document.addEventListener('pointerup', event => {
        const button = event.target.closest?.('button');
        if (!button || button.disabled || event.defaultPrevented) return;
        button.classList?.add('ps-button-feedback');
        window.setTimeout(() => button.classList?.remove('ps-button-feedback'), 220);
    });
    document.addEventListener('submit', event => {
        queueMicrotask(() => {
            if (event.defaultPrevented) return;
            const form = event.target;
            if (form.hasAttribute('wire:submit') || (form.target && form.target !== '_self')) return;
            const action = new URL(form.action || location.href, location.href);
            if (action.origin !== location.origin || form.hasAttribute('data-no-loading')) return;
            begin(event.submitter || form.querySelector('[type="submit"]'), true);
        });
    });
})();
