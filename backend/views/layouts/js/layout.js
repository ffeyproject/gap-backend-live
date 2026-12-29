$(function () {
    const bell = $('#inspection-bell');
    const menu = bell.find('ul.menu');
    let loading = false;
    let version = 0;

    function updateCount() {
        const count = menu.children('li').length;
        bell.find('.NotifCount').text(count);
        bell.toggle(count > 0);
    }

    function noticeTitle(item) {
        return item.stage === 'ready_to_ship' ? 'Barang Siap Kirim Gudang Jadi' : 'Inspeksi selesai';
    }

    function openInspection(item) {
        const details = $('<div>');
        const time = new Date(item.created_at * 1000).toLocaleString('id-ID');
        $('<p>').text('WO ' + item.wo).appendTo(details);
        $('<p>').text('Warna: ' + (item.color || '—')).appendTo(details);
        $('<p>').text('No. NK: ' + (item.nk || '—') + ' · Batch: ' + (item.lot || '—')).appendTo(details);
        $('<p>').text(item.source === 'MKL' ? 'Inspecting MKL BJ' : 'Inspecting').appendTo(details);
        const table = $('<table class="table table-condensed table-striped">').appendTo(details);
        const header = $('<tr>').appendTo($('<thead>').appendTo(table));
        ['Grade', 'PCS', 'Rol', item.unit].forEach(label => $('<th>').text(label).appendTo(header));
        const body = $('<tbody>').appendTo(table);
        const total = {label: 'Total', pieces: 0, rolls: 0, qty: 0};
        function addRow(parent, grade) {
            const row = $('<tr>').appendTo(parent);
            $('<td>').text(grade.label).appendTo(row);
            [grade.pieces, grade.rolls, grade.qty].forEach(value => {
                $('<td class="text-right">').text(value.toLocaleString('id-ID')).appendTo(row);
            });
        }
        item.grades.forEach(grade => {
            addRow(body, grade);
            total.pieces += grade.pieces;
            total.rolls += grade.rolls;
            total.qty += grade.qty;
        });
        addRow($('<tfoot style="font-weight:bold">').appendTo(table), total);
        $('<small>').text(time).appendTo(details);

        $.alert({
            title: noticeTitle(item),
            columnClass: 'col-md-6 col-md-offset-3 col-xs-12',
            content: details.html(),
            buttons: {ok: {text: 'Tutup'}},
            onOpen: function () {
                $.post(bell.data('read-url'), {id: item.id}).done(function () {
                    version++;
                    menu.children('[data-notice="' + item.id + '"]').remove();
                    updateCount();
                }).fail(function () {
                    $.alert('Gagal menandai sudah dibaca. Buka kembali notifikasi ini.');
                });
            }
        });
    }

    function refresh() {
        if (loading || document.hidden) return;
        loading = true;
        const current = version;
        const chat = $('#user-chat');
        $.ajax({url: checkUrl, type: 'POST', data: {chatAccount: chat.data('me')},
            dataType: 'json', global: false, timeout: 10000})
            .done(function (data) {
                if (data.chatUnread !== undefined && chat.find('section').prop('hidden')) {
                    chat.find('.chat-launch b').text(data.chatUnread).prop('hidden', !data.chatUnread);
                }
                $('#TaskUl').empty().append(data.task);
                $('#TaskCounnt1, #TaskCounnt2').text(data.task.length);
                if (current !== version) return;

                menu.empty();
                data.inspections.forEach(function (item) {
                    const row = $('<li>').attr('data-notice', item.id).appendTo(menu);
                    const link = $('<a href="#">').css('white-space', 'normal').appendTo(row);
                    $('<div>').addClass(item.stage === 'ready_to_ship' ? 'text-success' : 'text-primary')
                        .text(noticeTitle(item)).appendTo(link);
                    $('<strong>').text('WO ' + item.wo).appendTo(link);
                    $('<div>').text(item.color || '—').appendTo(link);
                    $('<div>').text('No. NK: ' + (item.nk || '—') + ' · Batch: ' + (item.lot || '—')).appendTo(link);
                    link.on('click', function (event) {
                        event.preventDefault();
                        $.getJSON(bell.data('detail-url'), {id: item.id})
                            .done(openInspection)
                            .fail(function () {
                                $.alert('Detail inspeksi tidak tersedia. Silakan periksa kembali daftar notifikasi.');
                                refresh();
                            });
                    });
                });
                updateCount();
            })
            .always(function () { loading = false; });
    }

    setTimeout(refresh, 1500);
    setInterval(refresh, 10000);
    document.addEventListener('visibilitychange', refresh);
});
