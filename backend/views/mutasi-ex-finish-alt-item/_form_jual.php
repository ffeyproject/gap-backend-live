<?php
/* @var $this yii\web\View */

use common\models\ar\TrnSc;
use common\models\ar\TrnScGreige;
use common\models\ar\TrnStockGreige;
?>

<style>
    .jual-modal-wrap {
        padding: 4px 12px 2px 12px;
        overflow-x: hidden;
    }
    .jual-summary-box {
        background: #f4f8fb;
        border: 1px solid #d6e4f0;
        border-left: 4px solid #3c8dbc;
        border-radius: 6px;
        padding: 12px 14px;
        margin-bottom: 14px;
    }
    .jual-summary-title {
        font-size: 12px;
        font-weight: 700;
        color: #2c3e50;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        margin-bottom: 10px;
    }
    .jual-section-card {
        background: #ffffff;
        border: 1px solid #e3e8ee;
        border-radius: 6px;
        padding: 12px 14px 4px 14px;
        margin-bottom: 12px;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
    }
    .jual-modal-wrap .form-group {
        margin-bottom: 12px;
    }
    .jual-modal-wrap label.field-label {
        font-size: 12px;
        font-weight: 600;
        color: #34495e;
        margin-bottom: 5px;
        display: block;
    }
    .jual-radio-group {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }
    .jual-radio-pill {
        flex: 1;
        min-width: 110px;
        margin: 0;
        padding: 7px 12px;
        border: 1px solid #d2d6de;
        border-radius: 5px;
        background: #fafafa;
        cursor: pointer;
        font-weight: 500;
        font-size: 13px;
        display: flex;
        align-items: center;
        gap: 6px;
        transition: all 0.15s ease;
    }
    .jual-radio-pill:hover {
        border-color: #3c8dbc;
        background: #f0f7fc;
    }
    .jual-radio-pill input[type="radio"] {
        margin: 0;
    }
    #ulEl {
        list-style: none;
        padding: 0;
        margin: 4px 0 0 0;
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }
    #ulEl li {
        background: #e8f1f8;
        color: #245269;
        border: 1px solid #c5dceb;
        border-radius: 12px;
        padding: 3px 10px;
        font-size: 12px;
        font-weight: 600;
    }
    .jual-modal-wrap .select2-container {
        width: 100% !important;
    }
</style>

<form id="FormMutasi" class="jual-modal-wrap">
    <!-- Ringkasan Barang Terpilih -->
    <div class="jual-summary-box">
        <div class="jual-summary-title">
            <i class="fa fa-cubes text-primary"></i> Ringkasan Item Terpilih
        </div>
        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label class="field-label" for="MotifItem">Item / Motif</label>
                    <input type="text" id="MotifItem" class="form-control input-sm" value="">
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label class="field-label" for="MotifQty">Quantity</label>
                    <input type="text" id="MotifQty" class="form-control input-sm" value="">
                </div>
            </div>
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label class="field-label" style="margin-bottom: 2px;">Ex WO / Nama Buyer</label>
            <ul id="ulEl"></ul>
        </div>
    </div>

    <!-- Form Utama 2 Kolom -->
    <div class="row">
        <div class="col-md-6">
            <div class="jual-section-card">
                <div class="form-group">
                    <label class="field-label" for="NamaBuyer">Nama Buyer <span class="text-danger">*</span></label>
                    <select id="NamaBuyer" class="form-control" name="customer_id"></select>
                </div>

                <div class="form-group">
                    <label class="field-label">Status Faktur <span class="text-danger">*</span></label>
                    <div class="jual-radio-group">
                        <label class="jual-radio-pill">
                            <input type="radio" name="is_resmi" id="isResmiResmi" value="1"> Resmi
                        </label>
                        <label class="jual-radio-pill">
                            <input type="radio" name="is_resmi" id="isResmiTidakResmi" value="0"> Tidak Resmi
                        </label>
                    </div>
                </div>

                <div class="form-group">
                    <label class="field-label" for="no_po">No. PO <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="no_po" placeholder="Masukkan Nomor PO ...">
                </div>

                <div class="form-group">
                    <label class="field-label" for="harga">Harga <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-addon">Rp</span>
                        <input type="text" class="form-control" id="harga" placeholder="Masukkan Harga ...">
                    </div>
                </div>

                <div class="form-group">
                    <label class="field-label" for="pembayaran">Pembayaran <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="pembayaran" placeholder="Contoh: Cash / Tempo 30 Hari ...">
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="jual-section-card">
                <div class="form-group">
                    <label class="field-label" for="tglKirim">Tgl. Pengiriman <span class="text-danger">*</span></label>
                    <div class="input-group date">
                        <div class="input-group-addon">
                            <span class="glyphicon glyphicon-calendar"></span>
                        </div>
                        <input type="text" class="form-control datepicker" name="tgl_awal" id="tglKirim" placeholder="Pilih tanggal pengiriman ..." readonly>
                    </div>
                </div>

                <div class="form-group">
                    <label class="field-label">Grade <span class="text-danger">*</span></label>
                    <div class="jual-radio-group">
                        <label class="jual-radio-pill">
                            <input type="radio" name="grade" id="gradeA" value="<?=TrnStockGreige::GRADE_A?>"> A Grade
                        </label>
                        <label class="jual-radio-pill">
                            <input type="radio" name="grade" id="gradeB" value="<?=TrnStockGreige::GRADE_B?>"> B Grade
                        </label>
                    </div>
                </div>

                <div class="form-group">
                    <label class="field-label">Jenis Order <span class="text-danger">*</span></label>
                    <div class="jual-radio-group">
                        <label class="jual-radio-pill">
                            <input type="radio" name="jenisOrder" id="JoDyeing" value="<?=TrnScGreige::PROCESS_DYEING?>"> Dyeing
                        </label>
                        <label class="jual-radio-pill">
                            <input type="radio" name="jenisOrder" id="JoPrinting" value="<?=TrnScGreige::PROCESS_PRINTING?>"> Printing
                        </label>
                    </div>
                </div>

                <div class="form-group">
                    <label class="field-label">Ongkir <span class="text-danger">*</span></label>
                    <div class="jual-radio-group">
                        <label class="jual-radio-pill">
                            <input type="radio" name="ongkir" id="OngkirPembeli" value="<?=TrnSc::ONGKOS_ANGKUT_PEMESAN?>"> Pembeli
                        </label>
                        <label class="jual-radio-pill">
                            <input type="radio" name="ongkir" id="OngkirPenjual" value="<?=TrnSc::ONGKOS_ANGKUT_PENJUAL?>"> Penjual
                        </label>
                    </div>
                </div>

                <div class="form-group">
                    <label class="field-label" for="komisi">Komisi <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="komisi" placeholder="Masukkan Komisi ...">
                </div>
            </div>
        </div>
    </div>

    <div class="jual-section-card" style="margin-bottom: 0;">
        <div class="form-group">
            <label class="field-label" for="keterangan">Keterangan</label>
            <textarea id="keterangan" class="form-control" rows="2" placeholder="Tambahkan catatan/keterangan jika ada ..."></textarea>
        </div>
    </div>
</form>
