jQuery(".dynamicform_wrapper").on("afterInsert", function(e, item) {
    jQuery(".dynamicform_wrapper .panel-title-address").each(function(index) {
        jQuery(this).html((index + 1))
    });
});

jQuery(".dynamicform_wrapper").on("afterDelete", function(e) {
    jQuery(".dynamicform_wrapper .panel-title-address").each(function(index) {
        jQuery(this).html((index + 1))
    });
});

$( "#BtnKonversi" ).click(function() {
    let yd = $("#inputYard").val();
    if (!yd.trim()) {
        $.alert({
            title: "Invalid",
            content: "Silahkan isi panjang Yard"
        });
    }else{
        let mToYd = yd * yToM;
        $("#inMeterRes").val(mToYd);
        /*$.alert({
            title: yd,
            content: yd * yToM
        });*/
    }
});

$(document).on('change', '.container-items input[name$="[panjang_m]"]', function() {
    var val = $(this).val();
    if (val && val.indexOf(',') !== -1) {
        $(this).val(val.replace(',', '.'));
    }
});

$('#BtnAddMultiple').on('click', function() {
    var qty = $('#qty-add-multiple').val().trim().replace(',', '.');
    var pcsInput = $('#pcs-add-multiple').val().trim();
    var pcs = Number(pcsInput);

    if (!/^\d+(?:\.\d+)?$|^\.\d+$/.test(qty) || !isFinite(Number(qty)) || Number(qty) <= 0 ||
        !/^\d+$/.test(pcsInput) || !Number.isSafeInteger(pcs) || pcs <= 0) {
        alert('Masukkan Qty dalam meter dan jumlah Pcs yang valid.');
        return;
    }

    var $wrapper = $('.dynamicform_wrapper');
    var $rows = $wrapper.find('.container-items > .item');
    var $firstQty = $rows.first().find('input[name$="[panjang_m]"]');
    var useEmptyRow = $rows.length === 1 && !$firstQty.val().trim();
    var rowsToAdd = pcs - (useEmptyRow ? 1 : 0);
    var itemLimit = $(this).data('item-limit');

    if ($rows.length + rowsToAdd > itemLimit) {
        alert('Jumlah item maksimal ' + itemLimit + ' baris.');
        return;
    }

    if (useEmptyRow) {
        $firstQty.val(qty).trigger('change');
    }

    var $addItem = $wrapper.find('.add-item').first();
    for (var i = 0; i < rowsToAdd; i++) {
        $addItem.trigger('click');
        $wrapper.find('.container-items > .item').last()
            .find('input[name$="[panjang_m]"]').val(qty);
    }

    $('#qty-add-multiple, #pcs-add-multiple').val('');
});
