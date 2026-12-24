const connected = new WeakSet();

function mountChat() {
    const root = document.querySelector('[data-chat]');
    if (!root || connected.has(root)) return;
    connected.add(root);

    const $ = selector => root.querySelector(selector);
    const admin = root.hasAttribute('data-admin');
    const url = root.dataset.url;
    const dialog = $('dialog');
    const form = $('[data-compose]');
    const log = $('[data-log]');
    const messages = $('[data-messages]');
    const body = form.elements.body;
    const drafts = new Map();
    let selected = '', filter = 'open', page = 1;
    let latest = 0, first = 0, restart = false, writing = false;
    let existing = root.dataset.existing === '1';
    let timer, reading, listKey, expired = false;

    function element(tag, text, css) {
        const el = document.createElement(tag);
        el.textContent = text;
        if (css) el.className = css;
        return el;
    }

    function time(iso) {
        const date = new Date(iso);
        return date.toLocaleString('id-ID', {
            ...(date.toDateString() !== new Date().toDateString() && { day: 'numeric', month: 'short' }),
            hour: '2-digit', minute: '2-digit',
        });
    }

    function error(message = '') {
        for (const node of root.querySelectorAll('[data-error],[data-list-error]')) {
            node.textContent = message;
            node.hidden = !message;
        }
    }

    async function request(endpoint, data, signal) {
        const res = await fetch(endpoint, {
            method: data ? 'POST' : 'GET', signal, cache: 'no-store',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            body: data ? JSON.stringify(data) : undefined,
        });
        if (res.redirected || [401, 403, 419].includes(res.status)) {
            expired = true;
            clearTimeout(timer);
            if (admin) {
                drafts.clear();
                $('.wc-inbox').replaceChildren(element('p', 'Sesi berakhir. Muat ulang halaman untuk masuk kembali.', 'wc-empty'));
            }
            throw Error('Sesi berakhir. Muat ulang halaman.');
        }
        if (res.status === 429) throw Error('Terlalu banyak permintaan. Tunggu sebentar.');
        if (res.status === 409) throw Error('Percakapan berubah. Periksa pesan terbaru.');
        if (res.status === 422) throw Error('Periksa isi pesan dan panjang nama.');
        if (!res.ok) throw Error('Chat belum bisa terhubung. Coba lagi sebentar.');
        return res.json();
    }

    function renderList(data) {
        $('[data-pending]').textContent = data.pending + ' belum dibalas';
        const key = JSON.stringify([data.chats, selected, page, data.more, filter]);
        if (key === listKey) return;
        listKey = key;
        const list = $('[data-chats]');
        list.replaceChildren();
        if (!data.chats.length) list.append(element('p', filter === 'pending' ? 'Semua pesan sudah dibalas.' : 'Belum ada percakapan.', 'wc-empty'));
        for (const item of data.chats) {
            const row = element('button', '', 'wc-row');
            row.type = 'button';
            row.setAttribute('aria-current', String(item.id === selected));
            const detail = element('span', '', 'wc-summary');
            detail.append(element('strong', item.name), element('span', item.preview));
            const stamp = element('span', time(item.time), 'wc-stamp');
            if (item.pending) stamp.append(element('i', 'Baru'));
            row.append(element('span', item.name[0].toUpperCase(), 'wc-avatar'), detail, stamp);
            row.onclick = () => choose(item.id, item.name);
            list.append(row);
        }
        $('[data-pages]').hidden = !data.more && page === 1;
        $('[data-page]').textContent = page;
        $('[data-prev]').disabled = page === 1;
        $('[data-next]').disabled = !data.more;
    }

    function reset() {
        latest = first = 0;
        messages.replaceChildren();
        $('[data-older]').hidden = $('[data-end]').hidden = true;
        log.scrollTop = 0;
    }

    function choose(id = '', name = '') {
        if (writing) return;
        if (selected) drafts.set(selected, body.value);
        selected = id;
        reset();
        body.value = drafts.get(id) || '';
        root.classList.toggle('wc-selected', !!id);
        $('[data-name]').textContent = name;
        $('[data-initial]').textContent = name.slice(0, 1).toUpperCase();
        $('[data-blank]').hidden = !!id;
        $('[data-thread]').hidden = !id;
        form.hidden = $('[data-close-chat]').hidden = true;
        refresh();
    }

    function renderThread(thread, older) {
        if (!thread) {
            if (!admin) {
                if (latest) reset();
                existing = false;
                form.elements.name.hidden = false;
                form.hidden = false;
            }
            return;
        }
        const initial = !latest;
        if (!admin) {
            existing = true;
            form.elements.name.hidden = true;
            if (!dialog.open && thread.messages.some(m => m.admin)) $('[data-unread]').hidden = false;
        } else {
            $('[data-close-chat]').hidden = thread.closed;
        }
        const follow = initial || log.scrollHeight - log.scrollTop - log.clientHeight < 70;
        const height = log.scrollHeight;
        const fragment = document.createDocumentFragment();
        for (const msg of thread.messages) {
            if (older ? msg.id >= first : msg.id <= latest) continue;
            const mine = msg.admin === admin;
            const entry = element('div', '', 'wc-bubble' + (mine ? ' wc-mine' : ''));
            entry.append(element('p', msg.body), element('time', time(msg.time)));
            fragment.append(entry);
            latest = Math.max(latest, msg.id);
        }
        if (initial || older) {
            first = thread.messages[0]?.id || first;
            $('[data-older]').hidden = !thread.older;
        }
        if (older) messages.prepend(fragment);
        else messages.append(fragment);
        form.hidden = thread.closed;
        $('[data-end]').hidden = !thread.closed;
        if (older) log.scrollTop += log.scrollHeight - height;
        else if (follow && thread.messages.length) log.scrollTop = log.scrollHeight;
    }

    function schedule() {
        clearTimeout(timer);
        if (!root.isConnected || document.hidden || restart || writing || expired) return;
        if (!admin && (!existing || !$('[data-end]').hidden)) return;
        timer = setTimeout(() => refresh(), admin || dialog.open ? 4000 : 15000);
    }

    async function refresh(older = false) {
        clearTimeout(timer);
        if (writing || restart || expired || !root.isConnected) return;
        reading?.abort();
        const controller = reading = new AbortController();
        const query = new URLSearchParams();
        if (admin) {
            query.set('filter', filter);
            query.set('page', page);
            if (selected) query.set('chat', selected);
        }
        if (older) query.set('before', first);
        else if (latest) query.set('after', latest);
        try {
            const data = await request(url + (admin ? '/inbox?' : '?') + query, null, controller.signal);
            if (controller.signal.aborted) return;
            if (admin) renderList(data);
            renderThread(data.thread, older);
            error();
        } catch (e) {
            if (!controller.signal.aborted) error(e instanceof TypeError ? 'Koneksi terputus. Periksa jaringan.' : e.message);
        } finally {
            if (controller === reading) schedule();
        }
    }

    async function submit(close = false) {
        if (writing || (!close && !body.value.trim())) return;
        clearTimeout(timer);
        reading?.abort();
        writing = true;
        form.querySelector('button').disabled = true;
        body.readOnly = true;
        try {
            const payload = close ? { last: latest } : { body: body.value.trim() };
            if (!admin) Object.assign(payload, { name: form.elements.name.value.trim(), restart });
            await request(admin ? url + '/' + selected + (close ? '/close' : '/reply') : url, payload);
            if (!close) {
                body.value = '';
                body.style.height = '';
                if (!admin) existing = true;
                restart = false;
                log.scrollTop = log.scrollHeight;
            }
            error();
        } catch (e) {
            error(e instanceof TypeError ? 'Koneksi terputus. Periksa pesan sebelum mencoba lagi.' : e.message);
            return;
        } finally {
            writing = false;
            body.readOnly = false;
            form.querySelector('button').disabled = false;
            schedule();
        }
        await refresh();
    }

    form.onsubmit = event => { event.preventDefault(); submit(); };
    body.oninput = () => {
        body.style.height = 'auto';
        body.style.height = Math.min(116, body.scrollHeight) + 'px';
    };
    body.onkeydown = event => {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing && matchMedia('(pointer:fine)').matches) {
            event.preventDefault();
            form.requestSubmit();
        }
    };
    $('[data-older]').onclick = () => refresh(true);

    if (admin) {
        $('[data-back-chat]').onclick = () => choose();
        $('[data-close-chat]').onclick = () => {
            if (confirm('Tandai percakapan ini selesai? Pengunjung bisa memulai chat baru.')) submit(true);
        };
        for (const tab of root.querySelectorAll('[data-filter]')) {
            tab.onclick = () => {
                if (writing) return;
                filter = tab.dataset.filter;
                page = 1;
                root.querySelectorAll('[data-filter]').forEach(t => t.setAttribute('aria-pressed', String(t === tab)));
                choose();
            };
        }
        $('[data-prev]').onclick = () => { if (!writing) { page--; choose(); } };
        $('[data-next]').onclick = () => { if (!writing) { page++; choose(); } };
        refresh();
    } else {
        form.elements.name.hidden = existing;
        $('[data-open-chat]').onclick = () => {
            dialog.showModal();
            $('[data-unread]').hidden = true;
            log.scrollTop = log.scrollHeight;
            if (existing) refresh();
        };
        $('[data-dismiss]').onclick = () => dialog.close();
        dialog.onclick = event => {
            const box = dialog.getBoundingClientRect();
            if (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom) dialog.close();
        };
        dialog.onclose = schedule;
        $('[data-restart]').onclick = () => {
            reset();
            restart = true;
            form.hidden = form.elements.name.hidden = false;
            form.reset();
            body.focus();
        };
        if (existing) refresh();
    }

    const resume = () => {
        if (document.hidden) clearTimeout(timer);
        else if (admin || existing || dialog?.open) refresh();
    };
    document.addEventListener('visibilitychange', resume);
    document.addEventListener('livewire:navigating', () => {
        clearTimeout(timer);
        reading?.abort();
        document.removeEventListener('visibilitychange', resume);
        connected.delete(root);
    }, { once: true });
}

mountChat();
document.addEventListener('livewire:navigated', mountChat);
