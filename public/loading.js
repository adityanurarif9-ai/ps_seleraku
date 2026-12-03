(() => {
    const root = document.documentElement;
    const bar = document.querySelector('.page-loading');
    let recovery;
    const finish = () => {
        root.classList.remove('is-navigating');
        if (bar) bar.hidden = true;
        document.querySelectorAll('[data-loading="true"]').forEach(button => {
            delete button.dataset.loading;
            button.removeAttribute('aria-busy');
        });
        clearTimeout(recovery);
        try { if (window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true) sessionStorage.setItem('ps-seleraku-booted', '1'); } catch (_) {}
    };
    const begin = (button) => {
        root.classList.add('is-navigating');
        if (bar) bar.hidden = false;
        if (button) { button.dataset.loading = 'true'; button.setAttribute('aria-busy', 'true'); }
        clearTimeout(recovery);
        recovery = window.setTimeout(finish, 15000);
    };
    const endWelcome = () => root.classList.remove('app-booting');
    const welcomeLeft = Math.max(0, (window.psWelcomeUntil || 0) - Date.now());
    if (welcomeLeft) window.setTimeout(endWelcome, welcomeLeft); else endWelcome();
    window.addEventListener('pageshow', (event = {}) => { finish(); if (event.persisted) endWelcome(); });
    window.addEventListener('load', finish, { once: true });
    if (document.readyState === 'complete') finish();

    document.addEventListener('click', event => {
        if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const link = event.target.closest?.('a[href]');
        if (!link || link.hasAttribute('data-no-loading') || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
        const url = new URL(link.href, location.href);
        if (url.origin !== location.origin || !['http:', 'https:'].includes(url.protocol) || (url.hash && url.pathname === location.pathname && url.search === location.search)) return;
        queueMicrotask(() => { if (!event.defaultPrevented) begin(); });
    });
    document.addEventListener('ps:loading', event => { if(event.detail?.active)begin(event.detail.button);else finish(); });
    document.addEventListener('pointerup', event => {
        const button=event.target.closest?.('button');
        if(!button||button.disabled||event.defaultPrevented)return;
        button.classList?.add('ps-button-feedback');
        window.setTimeout(()=>button.classList?.remove('ps-button-feedback'),220);
    });
    document.addEventListener('submit', event => {
        queueMicrotask(() => {
            if (event.defaultPrevented) return;
            const form = event.target;
            if (form.hasAttribute('wire:submit') || (form.target && form.target !== '_self')) return;
            const action = new URL(form.action || location.href, location.href);
            if (action.origin !== location.origin) return;
            begin(event.submitter || form.querySelector('[type="submit"]'));
        });
    });
})();
