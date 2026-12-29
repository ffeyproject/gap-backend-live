(function () {
    const root = document.getElementById('user-chat');
    const find = selector => root.querySelector(selector);
    const launch = find('.chat-launch');
    const panel = find('section');
    const back = find('.chat-back');
    const people = find('.chat-people');
    const search = find('input');
    const log = find('.chat-log');
    const scroll = find('.chat-scroll');
    const older = find('.chat-older');
    const input = find('textarea');
    const send = find('form button');
    const error = find('.chat-error');
    const drafts = new Map();
    let peer = 0;
    let contacts = [];
    let messages = [];
    let timer;
    let request;
    let read = 0;
    let acknowledged = 0;
    let sending = false;
    let retry;

    function post(action, data) {
        data.account = root.dataset.me;
        data[yii.getCsrfParam()] = yii.getCsrfToken();
        return $.ajax({url: root.dataset[action], type: 'POST', dataType: 'json',
            data: data, global: false, timeout: 12000});
    }

    function element(tag, text) {
        const node = document.createElement(tag);
        node.textContent = text;
        return node;
    }

    function notice(text) {
        error.textContent = text;
        error.hidden = !text;
    }

    function updateContacts() {
        const contact = contacts.find(item => Number(item.id) === peer);
        const online = contact && Number(contact.online);
        find('header strong').textContent = peer ? (contact ? contact.name : 'Percakapan') : 'Chat';
        const count = contacts.filter(item => Number(item.online)).length;
        find('header small').textContent = peer ? (online ? 'Online' : 'Offline') : count + ' pengguna online';
        input.disabled = !online || sending;
        send.disabled = !online || sending || !input.value.trim();
        input.placeholder = online ? 'Tulis pesan…' : 'Menunggu pengguna online';
        if (peer) return;

        const filter = search.value.trim().toLowerCase();
        people.textContent = '';
        contacts.forEach(item => {
            if (!item.name.toLowerCase().includes(filter)) return;
            const button = element('button', '');
            button.type = 'button';
            const dot = element('i', '');
            if (Number(item.online)) dot.className = 'online';
            const label = element('span', item.name);
            label.append(element('small', Number(item.online) ? 'Online' : 'Offline'));
            button.append(dot, label);
            if (item.unread) button.append(element('b', item.unread));
            button.onclick = () => show(Number(item.id));
            people.append(button);
        });
        if (!people.children.length) {
            people.append(element('p', filter ? 'Nama tidak ditemukan.' : 'Belum ada pengguna lain yang online.'));
        }
    }

    function renderMessages(data, previous) {
        const atBottom = scroll.scrollHeight - scroll.scrollTop - scroll.clientHeight < 40;
        const oldHeight = scroll.scrollHeight;
        const merged = new Map(messages.map(item => [item.id, item]));
        data.messages.forEach(item => merged.set(item.id, item));
        const rows = Array.from(merged.values()).sort((a, b) => a.id - b.id);
        if (data.readThrough) {
            rows.forEach((item, index) => {
                if (item.id <= data.readThrough && Number(item.sender_id) !== peer && !item.read_at) {
                    rows[index] = Object.assign({}, item, {read_at: true});
                }
            });
        }
        if (previous || !messages.length) older.hidden = !data.more;
        if (messages.length && JSON.stringify(rows) === JSON.stringify(messages)) return;
        messages = rows;
        log.textContent = '';
        if (!messages.length) log.append(element('p', 'Kirim pesan untuk memulai percakapan.'));
        messages.forEach(item => {
            const bubble = element('div', item.body);
            let stamp = new Date(item.sent_at * 1000).toLocaleString('id-ID', {
                day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit'
            });
            if (Number(item.sender_id) !== peer) {
                bubble.className = 'mine';
                stamp += item.read_at ? ' · Dibaca' : ' · Terkirim';
            }
            bubble.append(element('small', stamp));
            log.append(bubble);
        });
        if (previous) scroll.scrollTop += scroll.scrollHeight - oldHeight;
        else if (atBottom) scroll.scrollTop = scroll.scrollHeight;
    }

    function sync(previous = false) {
        if (request) request.abort();
        clearTimeout(timer);
        if (document.hidden || panel.hidden) return;
        const active = peer;
        if (active && document.hasFocus() && messages.length &&
            scroll.scrollHeight - scroll.scrollTop - scroll.clientHeight < 40) {
            read = messages[messages.length - 1].id;
        }
        const markRead = active && read > acknowledged ? read : 0;
        let delay = peer ? 3000 : 10000;
        request = post('sync', {
            peer: active, open: 1, incremental: 1, read: markRead,
            pending: messages.some(item => Number(item.sender_id) !== peer && !item.read_at) ? 1 : 0,
            after: !previous && messages.length ? messages[messages.length - 1].id : 0,
            before: previous && messages.length ? messages[0].id : 0
        }).done(data => {
            if (markRead) acknowledged = markRead;
            if (data.unread !== undefined) {
                find('.chat-launch b').hidden = !data.unread;
                find('.chat-launch b').textContent = data.unread;
            }
            if (data.contacts) {
                contacts = data.contacts;
                updateContacts();
            }
            if (active && (previous || !messages.length || data.messages.length || data.readThrough > 0)) {
                renderMessages(data, previous);
            }
            if (!retry) notice('');
        }).fail((xhr, status) => {
            if (xhr.status === 401 || xhr.status === 403) {
                delay = 0;
                contacts = [];
                messages = [];
                drafts.clear();
                log.textContent = '';
                people.textContent = '';
                input.value = '';
                input.disabled = send.disabled = true;
                notice('Sesi berakhir. Muat ulang halaman untuk masuk kembali.');
            } else if (status !== 'abort') {
                delay = 15000;
                notice('Chat belum tersambung. Mencoba kembali…');
            }
        }).always(() => {
            request = null;
            if (delay && !panel.hidden && !document.hidden) {
                timer = setTimeout(() => sync(), delay);
            }
        });
    }

    function show(id) {
        if (peer) drafts.set(peer, input.value);
        peer = id;
        messages = [];
        read = 0;
        acknowledged = 0;
        log.textContent = '';
        older.hidden = true;
        input.value = drafts.get(peer) || '';
        back.hidden = !peer;
        find('.chat-list').hidden = !!peer;
        find('.chat-thread').hidden = !peer;
        notice('');
        updateContacts();
        sync();
    }

    find('form').onsubmit = event => {
        event.preventDefault();
        const body = input.value.trim();
        if (!body || send.disabled || sending) return;
        if (!retry || retry.peer !== peer || retry.body !== body) {
            retry = {peer, body, key: Date.now() + '-' + Math.random().toString(36).slice(2)};
        }
        const target = peer;
        sending = true;
        back.disabled = true;
        updateContacts();
        post('send', Object.assign({}, retry)).done(data => {
            if (!data.sent) {
                notice('Penerima sedang offline. Pesan belum terkirim.');
                return;
            }
            retry = null;
            drafts.delete(target);
            input.value = '';
            scroll.scrollTop = scroll.scrollHeight;
            notice('');
        }).fail(() => notice('Pesan belum terkonfirmasi. Coba kirim kembali.'))
            .always(() => {
                sending = false;
                back.disabled = false;
                updateContacts();
                input.focus();
                sync();
            });
    };
    input.oninput = updateContacts;
    input.onkeydown = event => {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
            event.preventDefault();
            send.click();
        }
    };
    search.oninput = updateContacts;
    older.onclick = () => sync(true);
    back.onclick = () => show(0);
    launch.onclick = () => {
        panel.hidden = false;
        launch.hidden = true;
        launch.setAttribute('aria-expanded', 'true');
        sync();
    };
    find('.chat-close').onclick = () => {
        panel.hidden = true;
        launch.hidden = false;
        launch.setAttribute('aria-expanded', 'false');
        sync();
    };
    document.addEventListener('visibilitychange', () => sync());
    sync();
})();
