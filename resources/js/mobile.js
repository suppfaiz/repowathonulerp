// Use native dialogs for focus containment, Escape, and focus return.
let currentMenu;

function setupNavigation() {
    const menu = document.querySelector('#app-menu');
    if (!menu || currentMenu === menu) return;
    currentMenu = menu;
    const controller = new AbortController();
    const { signal } = controller;
    document.addEventListener('livewire:navigating', () => {
        controller.abort();
        currentMenu = null;
    }, { once: true });
    const search = menu.querySelector('input');
    const sections = [...menu.querySelectorAll('.menu-section')];
    const mobile = window.matchMedia('(width < 64rem)');

    // Keep authenticated content out of snapshots when leaving the ERP.
    const transitions = document.querySelector('#mobile-transitions');
    document.querySelectorAll('[data-leave-erp]').forEach(element => {
        element.addEventListener(element.matches('form') ? 'submit' : 'click', event => {
            if (!event.defaultPrevented && !event.metaKey && !event.ctrlKey && !event.shiftKey) {
                transitions.disabled = true;
            }
        });
    });
    window.addEventListener('pageshow', () => { transitions.disabled = false; }, { signal });

    function filterMenu() {
        const query = search.value.trim().toLowerCase();
        for (const section of sections) {
            const group = section.querySelector('h3').textContent.toLowerCase();
            for (const link of section.querySelectorAll('a')) {
                link.hidden = ![group, link.textContent].join(' ').toLowerCase().includes(query);
            }
            section.hidden = !section.querySelector('a:not([hidden])');
        }
        menu.querySelector('.menu-empty').hidden = sections.some(section => !section.hidden);
    }

    search.addEventListener('input', filterMenu);
    menu.querySelector('[data-clear]').addEventListener('click', () => {
        search.value = '';
        filterMenu();
        search.focus();
    });

    for (const sheet of document.querySelectorAll('.phone-sheet')) {
        sheet.querySelector('[data-dismiss]').addEventListener('click', () => sheet.close());
        sheet.addEventListener('click', event => {
            if (event.target !== sheet) return;
            const bounds = sheet.getBoundingClientRect();
            if (event.clientY < bounds.top || event.clientX < bounds.left || event.clientX > bounds.right) sheet.close();
        });
        enableSwipeDismiss(sheet);
        mobile.addEventListener('change', () => sheet.close(), { signal });
        window.addEventListener('pagehide', () => sheet.close(), { signal });
    }

    const grid = document.querySelector('.phone-shortcuts');
    if (grid) setupShortcuts(grid);

    document.querySelectorAll('[data-open]').forEach(trigger => {
        trigger.addEventListener('click', () => {
            const sheet = document.getElementById(trigger.dataset.open);
            if (sheet === menu) {
                search.value = '';
                filterMenu();
            }
            sheet.showModal();
            sheet.querySelector('.sheet-scroll').scrollTop = 0;
            if (trigger.hasAttribute('data-search')) search.focus();
            for (const row of sheet.querySelectorAll('.metric-row')) {
                const selected = row.dataset.name === trigger.dataset.metric;
                row.classList.toggle('highlight', selected);
                if (selected) row.scrollIntoView({ block: 'nearest' });
            }
        });
    });
}

setupNavigation();
document.addEventListener('livewire:navigate', () => {
    // Do not preserve an open dialog in the browser history snapshot.
    document.querySelectorAll('dialog.phone-sheet[open]').forEach(sheet => sheet.close());
});
document.addEventListener('livewire:navigated', () => {
    const changedPage = !currentMenu;
    setupNavigation();
    if (changedPage && matchMedia('(prefers-reduced-motion: no-preference)').matches) {
        document.querySelector('.erp-main')?.animate([
            { opacity: 0.8, transform: 'translateY(4px)' },
            { opacity: 1, transform: 'none' },
        ], { duration: 140, easing: 'ease-out' });
    }
});

function enableSwipeDismiss(sheet) {
    const handle = sheet.querySelector('.sheet-head');
    let start;
    handle.addEventListener('pointerdown', event => {
        if (event.pointerType === 'mouse' || !event.isPrimary || event.target.closest('button')) return;
        start = event.clientY;
        handle.setPointerCapture(event.pointerId);
    });
    handle.addEventListener('pointermove', event => {
        if (start === undefined || !event.isPrimary) return;
        sheet.style.translate = '0 ' + Math.max(0, event.clientY - start) + 'px';
    });
    handle.addEventListener('pointerup', event => {
        if (start !== undefined && event.isPrimary && event.clientY - start > 70) sheet.close();
    });
    handle.addEventListener('lostpointercapture', () => {
        start = undefined;
        sheet.style.translate = '';
    });
}

function setupShortcuts(grid) {
    const sheet = document.querySelector('#app-edit');
    const choices = [...sheet.querySelectorAll('[data-choice]')];
    const links = [...grid.querySelectorAll('a')];
    const allowed = links.map(link => link.dataset.route);
    const defaults = allowed.slice(0, 8);
    const key = grid.dataset.preference;
    const save = sheet.querySelector('[data-save]');
    const feedback = document.querySelector('.shortcut-feedback');
    let selected = defaults;
    let draft;

    try {
        const stored = JSON.parse(localStorage.getItem(key));
        if (Array.isArray(stored)) {
            const valid = [...new Set(stored)].filter(route => allowed.includes(route)).slice(0, 8);
            if (valid.length) selected = valid;
        }
    } catch { /* Storage may be unavailable in private browsing. */ }

    function renderGrid() {
        grid.dataset.count = selected.length;
        links.forEach(link => { link.hidden = !selected.includes(link.dataset.route); });
        // DOM order also determines keyboard and screen reader order.
        selected.forEach(route => grid.append(links[allowed.indexOf(route)]));
    }

    function renderChoices() {
        for (const choice of choices) {
            const position = draft.indexOf(choice.dataset.choice);
            choice.setAttribute('aria-pressed', position !== -1);
            choice.querySelector('.choice-number').textContent = position === -1 ? '' : position + 1;
            choice.disabled = position === -1 && draft.length === 8;
        }
        save.disabled = !draft.length;
        save.textContent = 'Simpan (' + draft.length + '/8)';
    }

    renderGrid();
    document.querySelector('[data-open="app-edit"]').addEventListener('click', () => {
        draft = [...selected];
        renderChoices();
    });
    for (const choice of choices) {
        choice.addEventListener('click', () => {
            const route = choice.dataset.choice;
            draft = draft.includes(route) ? draft.filter(item => item !== route) : [...draft, route];
            renderChoices();
        });
    }
    sheet.querySelector('[data-reset]').addEventListener('click', () => {
        draft = [...defaults];
        renderChoices();
    });
    save.addEventListener('click', () => {
        selected = draft;
        renderGrid();
        try {
            localStorage.setItem(key, JSON.stringify(selected));
            feedback.textContent = '';
        } catch {
            feedback.textContent = 'Pintasan sementara berlaku di halaman ini. Penyimpanan browser tidak tersedia.';
        }
        sheet.close();
    });
}
