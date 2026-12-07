var itemTable = $('#ItemsTable').DataTable({
    data: keluarItems,
    columns: [
        { "data": function (row, type, set) {return "-";}},
        { "data": "nama_greige" },
        { "data": "grade_name" },
        { "data": "qty_fmt" },
        { "data": "lot_lusi" },
        { "data": "lot_pakan" },
        { "data": "asal_greige_name" },
        {"data": function (row, type, set) {return '<button class="btn btn-xs btn-danger removeItemData"><i class="fa fa-trash"></i></button>';}},
    ],
    ordering: false,
    responsive: true,
    paging: false,
    searching: false,
    info: false,
    rowCallback: function(row, data, index) {
        $('td', row).eq(0).html(index +1);
    }
});

function updateItemsSummary() {
    var rows = itemTable.rows().data();
    var totalRoll = rows.length;
    var totalQty = 0;
    var selectedIds = {};

    for (var i = 0; i < rows.length; i++) {
        totalQty += parseFloat(rows[i].qty) || 0;
        selectedIds[rows[i].id] = true;
    }

    $('#items-total-roll').text(totalRoll + ' Roll');
    $('#items-total-qty').text(totalQty.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' M');

    // Tandai baris di StockGreigeGrid yang sudah masuk ke ItemsTable
    $('#StockGreigeGrid tbody tr').each(function () {
        var $cb = $(this).find('input.stock-check-item');
        if ($cb.length) {
            var itemData = $cb.data('item');
            if (itemData && selectedIds[itemData.id]) {
                $(this).addClass('success');
            } else {
                $(this).removeClass('success');
            }
        }
    });
}

function updateCheckedCount() {
    var count = $('#StockGreigeGrid tbody input.stock-check-item:checked').length;
    $('#checked-roll-count').text(count);
}

function addItem(e, data){
    e.preventDefault();

    for (var i = 0; i < itemTable.rows().data().length; i++) {
        if(data.id === itemTable.rows().data()[i].id){
            $.alert({
                title: 'Tidak Diizinkan',
                content: 'Item ini sudah diinput.',
            });
            return;
        }
    }

    itemTable.row.add(data).draw(false);
    updateItemsSummary();
}

function addItemsBulk(itemsList) {
    if (!itemsList || !itemsList.length) {
        $.alert({
            title: 'Peringatan',
            content: 'Belum ada roll yang diceklis.',
        });
        return;
    }

    var existingIds = {};
    var rows = itemTable.rows().data();
    for (var i = 0; i < rows.length; i++) {
        existingIds[rows[i].id] = true;
    }

    var toAdd = [];
    for (var j = 0; j < itemsList.length; j++) {
        var item = itemsList[j];
        if (item && !existingIds[item.id]) {
            existingIds[item.id] = true;
            toAdd.push(item);
        }
    }

    if (toAdd.length > 0) {
        itemTable.rows.add(toAdd).draw(false);
    }

    $('#StockGreigeGrid input[type="checkbox"]').prop('checked', false);
    $('#StockGreigeGrid tbody tr').removeClass('danger');
    updateCheckedCount();
    updateItemsSummary();
}

var lastCheckedStock = null;

$(document).on('click', '#StockGreigeGrid tbody input.stock-check-item', function (e) {
    var $checkboxes = $('#StockGreigeGrid tbody input.stock-check-item');
    if (e.shiftKey && lastCheckedStock && lastCheckedStock !== this) {
        var start = $checkboxes.index(this);
        var end = $checkboxes.index(lastCheckedStock);
        if (start !== -1 && end !== -1) {
            var checkedState = lastCheckedStock.checked;
            $checkboxes.slice(Math.min(start, end), Math.max(start, end) + 1).prop('checked', checkedState);
        }
    }
    lastCheckedStock = this;
    updateCheckedCount();
});

$(document).on('change', '#StockGreigeGrid thead input.select-on-check-all', function () {
    setTimeout(updateCheckedCount, 10);
});

$(document).on('click', '#btn-add-checked', function () {
    var items = [];
    $('#StockGreigeGrid tbody input.stock-check-item:checked').each(function () {
        var d = $(this).data('item');
        if (d) items.push(d);
    });
    addItemsBulk(items);
});

$(document).on('click', '#btn-add-all-page', function () {
    var items = [];
    $('#StockGreigeGrid tbody input.stock-check-item').each(function () {
        var d = $(this).data('item');
        if (d) items.push(d);
    });
    addItemsBulk(items);
});

$(document).on('click', '#btn-clear-items', function () {
    if (itemTable.rows().data().length < 1) return;
    $.confirm({
        title: 'Konfirmasi',
        content: 'Hapus semua item dari daftar?',
        buttons: {
            ya: {
                text: 'Ya, Hapus',
                btnClass: 'btn-danger',
                action: function () {
                    itemTable.clear().draw(false);
                    updateItemsSummary();
                }
            },
            batal: function () {}
        }
    });
});

$(document).on('pjax:success', function () {
    lastCheckedStock = null;
    updateCheckedCount();
    updateItemsSummary();
});

$('#ItemsTable tbody').on( 'click', 'button.removeItemData', function () {
    var row = itemTable.row( $(this).parents('tr') );
    row.remove().draw(false);
    updateItemsSummary();
});

updateItemsSummary();

const JENIS_MAKLOON = 3;
const JENIS_INTERNAL = 5;

function handleJenisChange(jenisVal) {
    let jenis = parseInt(jenisVal);
    if (jenis === JENIS_INTERNAL) {
        $('#field-wo-container').show();
        $('#field-no-referensi-container').hide();
    } else {
        $('#field-wo-container').hide();
        $('#select-wo').val(null).trigger('change');
        $('#field-no-referensi-container').show();
        if (jenis === JENIS_MAKLOON) {
            $('#field-no-referensi-container label.control-label').text('Nomor Surat Jalan');
            $('#trngreigekeluar-no_referensi').attr('placeholder', 'Masukkan Nomor Surat Jalan...');
        } else {
            $('#field-no-referensi-container label.control-label').text('Nomor Referensi');
            $('#trngreigekeluar-no_referensi').attr('placeholder', 'Masukkan Nomor Referensi...');
        }
    }
}

$('#trngreigekeluar-jenis').on('change', function () {
    handleJenisChange($(this).val());
});

$('#select-wo').on('select2:select', function(e) {
    let data = e.params.data;
    $('#trngreigekeluar-no_referensi').val(data.text);
});

$('#select-wo').on('select2:unselect', function(e) {
    $('#trngreigekeluar-no_referensi').val('');
});

$('#GreigeKeluarForm').on('beforeSubmit', function () {
    var $yiiform = $(this);

    let dataItems = [];
    itemTable.rows().every( function (rowIdx, tableLoop, rowLoop) {
        dataItems.push(this.data());
    });

    if(dataItems.length < 1){
        $.alert({
            title: 'Gagal!',
            content: 'Tidak ada item untuk disimpan.!',
        });
    }else {
        $.blockUI();

        let formData = $yiiform.serializeArray();
        formData.push({name: 'items', value: JSON.stringify(dataItems)});
        $.ajax({
            type: $yiiform.attr('method'),
            url: $yiiform.attr('action'),
            data: formData,
            beforeSend: function(jqXHR, settings){},
            success: function(data, textStatus, jqXHR){
                if(data.success) {
                    //console.log(data);
                    window.location.replace(data.redirect);
                } else if (data.validation) {
                    // server validation failed
                    $yiiform.yiiActiveForm('updateMessages', data.validation, true); // renders validation messages at appropriate places
                }else {
                    $.alert({
                        title: 'Gagal!',
                        content: 'incorrect server response!',
                    });
                }
            },
            error: function(jqXHR, textStatus, errorThrown){
                //console.log(jqXHR);
                let msg = textStatus;

                if(jqXHR.responseJSON){
                    msg = jqXHR.responseJSON.message;
                }

                $.alert({
                    title: errorThrown,
                    content: msg,
                });
            },
            complete: function(){
                $.unblockUI();
            }
        });
    }

    return false;
});
