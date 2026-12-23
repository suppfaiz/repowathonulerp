const menu = document.querySelector('.menu-mobile');
if (menu) {
    document.addEventListener('click', event => {
        if (!menu.contains(event.target) || event.target.closest('a')) menu.open = false;
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && menu.open) {
            menu.open = false;
            menu.querySelector('summary').focus();
        }
    });
    menu.addEventListener('focusout', event => {
        if (event.relatedTarget && !menu.contains(event.relatedTarget)) menu.open = false;
    });
}

const photos = document.querySelectorAll('.campus-photos img');
if (photos.length > 1) {
    const bar = document.querySelector('.photo-bar');
    let index = 0;
    function showPhoto(step) {
        photos[index].hidden = true;
        index = (index + step + photos.length) % photos.length;
        photos[index].hidden = false;
        bar.querySelector('[data-index]').textContent = String(index + 1).padStart(2, '0');
        bar.querySelector('.photo-track span').style.width = (index + 1) / photos.length * 100 + '%';
        bar.querySelector('[aria-live]').textContent = photos[index].alt;
    }
    bar.querySelectorAll('button').forEach(button => {
        button.addEventListener('click', () => showPhoto(Number(button.dataset.step)));
    });
    bar.hidden = false;
}

const tablist = document.querySelector('.study-tabs [role="tablist"]');
if (tablist) {
    const tabs = [...tablist.querySelectorAll('[role="tab"]')];
    function selectTab(active) {
        for (const tab of tabs) {
            const panel = document.getElementById(tab.getAttribute('aria-controls'));
            tab.setAttribute('aria-selected', tab === active);
            tab.tabIndex = tab === active ? 0 : -1;
            panel.setAttribute('role', 'tabpanel');
            panel.setAttribute('aria-labelledby', tab.id);
            panel.tabIndex = 0;
            panel.hidden = tab !== active;
        }
    }
    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => selectTab(tab));
        tab.addEventListener('keydown', event => {
            const destinations = {
                ArrowLeft: (index + tabs.length - 1) % tabs.length,
                ArrowRight: (index + 1) % tabs.length,
                Home: 0,
                End: tabs.length - 1,
            };
            const next = tabs[destinations[event.key]];
            if (next) {
                event.preventDefault();
                selectTab(next);
                next.focus();
            }
        });
    });
    selectTab(tabs[0]);
    tablist.hidden = false;
}

const printReceipt = document.querySelector('[data-print-receipt]');
if (printReceipt) {
    printReceipt.hidden = false;
    printReceipt.addEventListener('click', () => window.print());
}
